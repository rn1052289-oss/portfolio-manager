<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

final class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice)
            && $invoice->status === Invoice::STATUS_DRAFT;
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice)
            && $invoice->status === Invoice::STATUS_DRAFT;
    }

    public function restore(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function forceDelete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function send(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice)
            && in_array($invoice->status, [
                Invoice::STATUS_DRAFT,
                Invoice::STATUS_SENT,
                Invoice::STATUS_OVERDUE,
            ], true);
    }

    public function markAsPaid(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice)
            && in_array($invoice->status, [
                Invoice::STATUS_SENT,
                Invoice::STATUS_OVERDUE,
            ], true);
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice)
            && in_array($invoice->status, [
                Invoice::STATUS_DRAFT,
                Invoice::STATUS_SENT,
                Invoice::STATUS_OVERDUE,
            ], true);
    }

    private function ownsInvoice(User $user, Invoice $invoice): bool
    {
        return $invoice->user_id === $user->id;
    }
}
