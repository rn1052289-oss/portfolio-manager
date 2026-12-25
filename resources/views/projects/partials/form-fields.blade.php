<section class="editor-section">
    <div class="editor-section__side">
        <span class="editor-section__number">1</span>
        <h2>基本情報</h2>
    </div>

    <div class="editor-section__body">
        <div class="form-field">
            <label for="title">
                案件名 <span>必須</span>
            </label>

            <input id="title" type="text" name="title" value="{{ old('title', $project->title) }}"
                placeholder="例）Webサイト制作案件">

            @error('title')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-field">
            <label for="customer_id">顧客</label>

            <select id="customer_id" name="customer_id" aria-describedby="customer_id_help">
                <option value="">登録済みの顧客から選ばない</option>

                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) old('customer_id', $project->customer_id) === (string) $customer->id)>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>

            <p id="customer_id_help" class="form-help">
                選ぶと、請求書を作るときに請求先が自動で入ります。
                <a href="{{ route('customers.create') }}">顧客を登録する</a>
            </p>

            @error('customer_id')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-field">
            <label for="client_name">クライアント名</label>

            <input id="client_name" type="text" name="client_name"
                value="{{ old('client_name', $project->client_name) }}" placeholder="例）株式会社サンプル"
                aria-describedby="client_name_help">

            <p id="client_name_help" class="form-help">顧客を選ばない場合は必ず入力してください。選んだ場合は顧客名が使われます。</p>

            @error('client_name')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-field">
            <label for="description">概要</label>

            <textarea id="description" name="description" rows="5" maxlength="500"
                placeholder="例）5ページ構成のWebサイト制作。お問い合わせフォーム、レスポンシブ対応、基本SEOを含む。">{{ old('description', $project->description) }}</textarea>

            <div class="form-help-row">
                <p class="form-count">最大500文字</p>
            </div>

            @error('description')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>

<section class="editor-section">
    <div class="editor-section__side">
        <span class="editor-section__number">2</span>
        <h2>進捗・条件</h2>
    </div>

    <div class="editor-section__body">
        <div class="form-grid">
            <div class="form-field">
                <label for="status">
                    ステータス <span>必須</span>
                </label>

                <select id="status" name="status">
                    <option value="not_started" @selected(old('status', $project->status) === 'not_started')>
                        未着手
                    </option>
                    <option value="in_progress" @selected(old('status', $project->status) === 'in_progress')>
                        進行中
                    </option>
                    <option value="completed" @selected(old('status', $project->status) === 'completed')>
                        完了
                    </option>
                    <option value="paused" @selected(old('status', $project->status) === 'paused')>
                        保留
                    </option>
                </select>

                @error('status')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="priority">
                    優先度 <span>必須</span>
                </label>

                <select id="priority" name="priority">
                    <option value="high" @selected(old('priority', $project->priority) === 'high')>
                        高
                    </option>

                    <option value="medium" @selected(old('priority', $project->priority) === 'medium')>
                        中
                    </option>

                    <option value="low" @selected(old('priority', $project->priority) === 'low')>
                        低
                    </option>
                </select>

                @error('priority')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="budget">予算</label>

                <div class="input-with-unit">
                    <input id="budget" type="number" name="budget"
                        value="{{ old('budget', $project->budget) }}" placeholder="例）120000" min="0">
                    <span>円</span>
                </div>

                @error('budget')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="start_date">開始日</label>

                <input id="start_date" type="date" name="start_date"
                    value="{{ old('start_date', optional($project->start_date)->format('Y-m-d')) }}">

                @error('start_date')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="deadline">納期</label>

                <input id="deadline" type="date" name="deadline"
                    value="{{ old('deadline', optional($project->deadline)->format('Y-m-d')) }}">

                @error('deadline')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</section>

<section class="editor-section">
    <div class="editor-section__side">
        <span class="editor-section__number">3</span>
        <h2>カテゴリ・タグ</h2>
    </div>

    <div class="editor-section__body">
        @php
            $selectedCategoryId = old('category_id', $project->category_id);

            $selectedTagIds = collect(old('tag_ids', $project->tags->pluck('id')->all()))
                ->map(fn($id) => (string) $id)
                ->all();
        @endphp

        <div class="form-field">
            <label for="category_id">カテゴリ</label>

            <select id="category_id" name="category_id">
                <option value="" @selected(blank($selectedCategoryId))>
                    未分類
                </option>

                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $selectedCategoryId === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            @if ($categories->isEmpty())
                <p class="form-help">
                    まだカテゴリがありません。必要な場合はカテゴリ管理画面から追加してください。
                </p>
            @endif

            @error('category_id')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-field form-field--tags">
            <div class="form-label-row">
                <label>タグ</label>
                <span class="form-label-badge">複数選択可</span>
            </div>

            @if ($tags->isEmpty())
                <div class="empty-inline">
                    <p class="empty-inline__title">まだタグがありません</p>
                    <p class="empty-inline__text">
                        タグ管理画面でタグを作成すると、ここで選択できるようになります。
                    </p>
                </div>
            @else
                <div class="tag-check-list">
                    @foreach ($tags as $tag)
                        <label class="tag-check">
                            <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" class="tag-check__input"
                                @checked(in_array((string) $tag->id, $selectedTagIds, true))>

                            <span class="tag-check__box"></span>

                            <span class="tag-check__text">
                                {{ $tag->name }}
                            </span>
                        </label>
                    @endforeach
                </div>

            @endif

            @error('tag_ids')
                <p class="form-error">{{ $message }}</p>
            @enderror

            @error('tag_ids.*')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>

<section class="editor-section">
    <div class="editor-section__side">
        <span class="editor-section__number">4</span>
        <h2>案件画像</h2>
    </div>

    <div class="editor-section__body">
        <div class="form-field">
            <div class="form-label-row">
                <label for="cover_image">代表画像</label>
                <span class="form-label-badge">任意</span>
            </div>

            <div class="project-image-upload">
                <div class="project-image-upload__intro">
                    <div class="project-image-upload__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M12 16V4M12 4L7.5 8.5M12 4L16.5 8.5" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M5 14V18C5 19.1046 5.89543 20 7 20H17C18.1046 20 19 19.1046 19 18V14"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div>
                        <p class="project-image-upload__title">
                            画像を選択
                        </p>
                    </div>
                </div>

                <input id="cover_image" type="file" name="cover_image" class="project-image-upload__input"
                    accept="image/jpeg,image/png,image/webp" aria-describedby="cover_image_help">
            </div>

            <p id="cover_image_help" class="form-help">
                @if ($project->cover_image_path)選択しなければ今の画像をそのまま使います。@endif JPG、JPEG、PNG、WebP形式、最大5MBです。
            </p>

            @error('cover_image')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>
