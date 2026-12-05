{{--
    Q&A partial for the lesson player (worker 3 includes it in the lesson view).
    Expects: $lesson (with ->questions ->answers ->user eager loaded by the caller).
--}}
<div class="section qa-section" id="qa">
    <div class="section-head">
        <h2>الأسئلة والمناقشة</h2>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @forelse($lesson->questions as $question)
        <div class="qa-question mb-3">
            <p class="mb-2">
                <b>{{ $question->user->name }}</b>
                <span class="text-muted">— {{ $question->created_at->format('Y-m-d') }}</span>
            </p>
            <p>{{ $question->body }}</p>

            @foreach($question->answers as $answer)
                <div class="qa-answer mt-2" style="border-right: 3px solid var(--turquoise); padding-right: 12px;">
                    <p class="mb-2">
                        <b>{{ $answer->user->name }}</b>
                        @if($answer->is_instructor)
                            <span class="badge badge-teal">المدرب</span>
                        @endif
                        <span class="text-muted">— {{ $answer->created_at->format('Y-m-d') }}</span>
                    </p>
                    <p>{{ $answer->body }}</p>
                </div>
            @endforeach

            @auth
                <form action="{{ route('qa.answer', $question) }}" method="POST" class="mt-2">
                    @csrf
                    <div class="form-group">
                        <textarea name="body" rows="2" class="form-control" placeholder="اكتب إجابتك…" required maxlength="2000"></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm">إرسال الإجابة</button>
                </form>
            @endauth
        </div>
    @empty
        <p class="empty-state"><b>لا توجد أسئلة بعد</b>كن أول من يسأل عن هذا الدرس.</p>
    @endforelse

    @auth
        <form action="{{ route('qa.ask', $lesson) }}" method="POST" class="mt-4">
            @csrf
            <div class="form-group">
                <label for="question-body">اطرح سؤالاً عن هذا الدرس</label>
                <textarea id="question-body" name="body" rows="3" class="form-control" placeholder="اكتب سؤالك هنا…" required maxlength="2000">{{ old('body') }}</textarea>
                @if(isset($errors) && $errors->has('body'))<div class="form-error">{{ $errors->first('body') }}</div>@endif
            </div>
            <button type="submit" class="btn btn-primary">إرسال السؤال</button>
        </form>
    @else
        <p class="mt-3"><a href="{{ route('login') }}" class="btn btn-outline">سجّل الدخول لطرح سؤال</a></p>
    @endauth
</div>
