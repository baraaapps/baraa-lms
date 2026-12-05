{{-- Shared course form fields (create / edit). Expects $course (nullable) and $categories. --}}
<div class="form-group">
    <label for="title">عنوان الدورة *</label>
    <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $course->title ?? '') }}" required>
    @error('title')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="slug">الرابط المختصر (slug) * — أحرف إنجليزية وأرقام وشرطات فقط، مثال: laravel-basics</label>
    <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $course->slug ?? '') }}" required dir="ltr" style="text-align:left">
    @error('slug')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="category_id">الفئة *</label>
    <select name="category_id" id="category_id" class="form-control" required>
        <option value="">— اختر الفئة —</option>
        @foreach($categories as $category)
            <option value="{{ $category->id }}" @selected((string) old('category_id', $course->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    @error('category_id')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="description">وصف مختصر *</label>
    <textarea name="description" id="description" class="form-control" rows="3" required>{{ old('description', $course->description ?? '') }}</textarea>
    @error('description')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="content">نبذة مطوّلة عن الدورة</label>
    <textarea name="content" id="content" class="form-control" rows="5">{{ old('content', $course->content ?? '') }}</textarea>
    @error('content')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="price">السعر (ر.س) — قبل ضريبة القيمة المضافة، 0 = مجانية *</label>
    <input type="number" name="price" id="price" class="form-control" step="0.01" min="0" value="{{ old('price', $course->price ?? 0) }}" required>
    <p class="text-muted">السعر المعروض للطلاب سيكون شامل الضريبة 15% (مثال: 249 تصبح 286.35 ر.س).</p>
    @error('price')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="level">المستوى *</label>
    <select name="level" id="level" class="form-control" required>
        <option value="beginner" @selected(old('level', $course->level ?? 'beginner') === 'beginner')>مبتدئ</option>
        <option value="intermediate" @selected(old('level', $course->level ?? '') === 'intermediate')>متوسط</option>
        <option value="advanced" @selected(old('level', $course->level ?? '') === 'advanced')>متقدم</option>
    </select>
    @error('level')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="language">اللغة</label>
    <input type="text" name="language" id="language" class="form-control" value="{{ old('language', $course->language ?? 'العربية') }}">
    @error('language')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="duration_hours">عدد الساعات</label>
    <input type="number" name="duration_hours" id="duration_hours" class="form-control" min="0" value="{{ old('duration_hours', $course->duration_hours ?? '') }}">
    @error('duration_hours')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="image">مسار الصورة (اختياري)</label>
    <input type="text" name="image" id="image" class="form-control" value="{{ old('image', $course->image ?? '') }}" dir="ltr" style="text-align:left">
    @error('image')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="meta_title">عنوان SEO</label>
    <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $course->meta_title ?? '') }}">
    @error('meta_title')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label for="meta_description">وصف SEO</label>
    <textarea name="meta_description" id="meta_description" class="form-control" rows="2">{{ old('meta_description', $course->meta_description ?? '') }}</textarea>
    @error('meta_description')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div class="form-group">
    <label>
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $course->is_published ?? false))>
        نشر الدورة (ظاهرة للطلاب)
    </label>
</div>
