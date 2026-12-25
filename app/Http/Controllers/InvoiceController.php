<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use App\Services\InvoiceNumberGenerator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class InvoiceController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = Invoice::query()
            ->where('user_id', auth()->id())
            ->with([
                'project:id,title',
                'customer:id,name',
            ])
            ->latest('id')
            ->paginate(10);

        return view('invoices.index', [
            'invoices' => $invoices,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Invoice::class);

        return view('invoices.form', [
            'invoice' => null,
            ...$this->formOptions((int) auth()->id()),
        ]);
    }

    public function store(
        StoreInvoiceRequest $request,
        InvoiceNumberGenerator $invoiceNumberGenerator
    ): RedirectResponse {
        $this->authorize('create', Invoice::class);

        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($validated, $user, $invoiceNumberGenerator): void {
            $invoice = new Invoice([
                ...$this->invoiceAttributes($user, $validated),
                'invoice_number' => $invoiceNumberGenerator->generate(
                    $user->id,
                    Carbon::parse($validated['issued_at']),
                ),
                'public_token' => (string) Str::uuid(),
                'currency' => 'jpy',
                'status' => Invoice::STATUS_DRAFT,
                'send_count' => 0,
            ]);

            $invoice->user_id = $user->id;
            $invoice->save();
        });

        return redirect()
            ->route('invoices.index')
            ->with('success', '請求書を下書きとして保存しました。');
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load([
            'project:id,title',
            'customer:id,name',
        ])->loadCount('payments');

        return view('invoices.show', [
            'invoice' => $invoice,
        ]);
    }

    public function edit(Invoice $invoice): View
    {
        $this->authorize('update', $invoice);

        return view('invoices.form', [
            'invoice' => $invoice,
            ...$this->formOptions((int) auth()->id()),
        ]);
    }

    public function update(
        UpdateInvoiceRequest $request,
        Invoice $invoice,
        InvoiceNumberGenerator $invoiceNumberGenerator
    ): RedirectResponse {
        $this->authorize('update', $invoice);

        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($invoice, $validated, $user, $invoiceNumberGenerator): void {
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 画面を開いてから送信された請求書を書き換えないよう、ロック後にもう一度確認する。
            $this->authorize('update', $lockedInvoice);

            $issuedAt = Carbon::parse($validated['issued_at']);

            // 請求書番号には発行年月が入るため、月が変わったときだけ採番し直す。
            if ($lockedInvoice->issued_at?->format('Ym') !== $issuedAt->format('Ym')) {
                $lockedInvoice->invoice_number = $invoiceNumberGenerator->generate($user->id, $issuedAt);
            }

            $lockedInvoice->fill($this->invoiceAttributes($user, $validated))->save();
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', '請求書を更新しました。');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $this->authorize('delete', $invoice);

        $result = DB::transaction(function () use ($invoice): string {
            /*
             * 編集・送信・決済開始などとの競合を避けるため、
             * 削除対象の請求書を排他ロックして再取得します。
             */
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            /*
             * 最初の認可後にステータスが変わった可能性を考慮し、
             * ロック取得後にもう一度削除権限を確認します。
             */
            $this->authorize('delete', $lockedInvoice);

            /*
             * Paymentが存在する請求書を削除すると、
             * payments.invoice_idがnullになり、
             * 決済履歴と請求書の対応が切れてしまいます。
             *
             * 監査性を保つため、1件でも決済履歴があれば
             * 下書きであっても削除を拒否します。
             */
            if ($lockedInvoice->payments()->exists()) {
                return 'has_payments';
            }

            $lockedInvoice->delete();

            return 'deleted';
        });

        if ($result === 'has_payments') {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with(
                    'error',
                    '決済履歴が紐づいている請求書は削除できません。'
                );
        }

        return redirect()
            ->route('invoices.index')
            ->with(
                'success',
                '請求書を削除しました。'
            );
    }

    /**
     * @return array{
     *     projects: Collection<int, Project>,
     *     customers: Collection<int, Customer>
     * }
     */
    private function formOptions(int $userId): array
    {
        $projects = Project::query()
            ->where('user_id', $userId)
            ->select([
                'id',
                'customer_id',
                'title',
                'client_name',
            ])
            ->orderBy('title')
            ->get();

        $customers = Customer::query()
            ->where('user_id', $userId)
            ->select([
                'id',
                'name',
                'contact_name',
            ])
            ->orderBy('name')
            ->get();

        return [
            'projects' => $projects,
            'customers' => $customers,
        ];
    }

    /**
     * 登録と更新で共通の保存内容を作ります。
     *
     * 税額と合計は、ブラウザから届いた値を使わず小計から計算し直します。
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function invoiceAttributes(User $user, array $validated): array
    {
        $project = $user->projects()->findOrFail($validated['project_id']);
        $customer = $user->customers()->findOrFail($validated['customer_id']);
        $issuedOn = Carbon::parse($validated['issued_at'])->toDateString();

        $subtotal = (int) $validated['subtotal'];
        $taxAmount = $this->calculateTaxAmount($subtotal);

        return [
            'project_id' => $project->id,
            'customer_id' => $customer->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $subtotal + $taxAmount,
            'tax_rate' => Invoice::DEFAULT_TAX_RATE,
            'tax_rounding_method' => Invoice::TAX_ROUNDING_FLOOR,
            'transaction_date' => $issuedOn,
            'issued_at' => $issuedOn,
            'due_date' => $validated['due_date'],
            ...$this->customerSnapshot($customer),
            ...$this->issuerSnapshot($user->businessProfile),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function customerSnapshot(Customer $customer): array
    {
        return [
            'billing_name' => $customer->name,
            'billing_contact_name' => $customer->contact_name,
            'billing_email' => $customer->email,
            'billing_phone' => $customer->phone,
            'billing_postal_code' => $customer->postal_code,
            'billing_address' => $customer->address,
        ];
    }

    /**
     * BusinessProfileから発行者スナップショットを作成します。
     *
     * BusinessProfileが未登録の場合はnullを保存します。
     * PDF生成時には必要な発行者情報が揃っているか、
     * 別の処理で確認します。
     *
     * @return array<string, string|null>
     */
    private function issuerSnapshot(
        ?BusinessProfile $businessProfile
    ): array {
        return [
            'issuer_business_name' => $businessProfile?->business_name,

            'issuer_representative_name' => $businessProfile?->representative_name,

            'issuer_email' => $businessProfile?->email,

            'issuer_phone' => $businessProfile?->phone,

            'issuer_postal_code' => $businessProfile?->postal_code,

            'issuer_address' => $businessProfile?->address,

            'issuer_registration_number' => $businessProfile?->invoice_registration_number,

            'issuer_bank_name' => $businessProfile?->bank_name,

            'issuer_bank_branch_name' => $businessProfile?->bank_branch_name,

            'issuer_bank_account_type' => $businessProfile?->bank_account_type,

            /*
             * Model経由で取得しているため、
             * BusinessProfile側で復号された値です。
             *
             * Invoiceへ保存するときはInvoiceモデルの
             * encrypted castにより再暗号化されます。
             */
            'issuer_bank_account_number' => $businessProfile?->bank_account_number,

            'issuer_bank_account_holder' => $businessProfile?->bank_account_holder,
        ];
    }

    private function calculateTaxAmount(int $subtotal): int
    {
        return intdiv(
            $subtotal * Invoice::DEFAULT_TAX_RATE,
            100
        );
    }
}
