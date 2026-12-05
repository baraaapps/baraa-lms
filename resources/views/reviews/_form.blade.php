{{--
    Review form partial — included on the course page by worker 1.
    Expects: $course. Optional: $userReview (the current user's existing review, if any).
    Only enrolled students see this form; the controller enforces it (403 otherwise).
--}}
@auth
    <div class="section review-form" id="review-form">
        <div class="section-head">
            <h2>{{ isset($userReview) && $userReview ? 'تعديل تقييمك' : 'قيّم هذه الدورة' }}</h2>
        </div>

        <form action="{{ route('reviews.store', $course) }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="review-rating">التقييم (من 1 إلى 5)</label>
                <select id="review-rating" name="rating" class="form-control" required>
                    @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" {{ (int) old('rating', isset($userReview) && $userReview ? $userReview->rating : 5) === $i ? 'selected' : '' }}>
                            {{ $i }} {{ $i === 5 ? '— ممتاز' : ($i === 1 ? '— ضعيف' : '') }}
                        </option>
                    @endfor
                </select>
                @if(isset($errors) && $errors->has('rating'))<div class="form-error">{{ $errors->first('rating') }}</div>@endif
            </div>

            <div class="form-group">
                <label for="review-body">رأيك في الدورة (اختياري)</label>
                <textarea id="review-body" name="body" rows="3" class="form-control" maxlength="2000">{{ old('body', isset($userReview) && $userReview ? $userReview->body : '') }}</textarea>
                @if(isset($errors) && $errors->has('body'))<div class="form-error">{{ $errors->first('body') }}</div>@endif
            </div>

            <button type="submit" class="btn btn-primary">{{ isset($userReview) && $userReview ? 'تحديث التقييم' : 'إرسال التقييم' }}</button>
        </form>
    </div>
@endauth
