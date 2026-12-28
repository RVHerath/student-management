@extends('layouts.app')

@section('title', 'Add Learning Resource')
@section('page-title', 'Add a learning resource')
@section('page-description', 'Share a course file, image, or secure web link with enrolled students.')
@section('page-action')
    <a href="{{ route('learning-resources.index') }}" class="btn btn-outline-secondary">Back to resources</a>
@endsection

@section('content')
    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form action="{{ route('learning-resources.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="course_offering_id">Course offering</label>
                        <select class="form-select" id="course_offering_id" name="course_offering_id" required>
                            <option value="">Select a course</option>
                            @foreach($offerings as $offering)
                                <option value="{{ $offering->id }}" @selected(old('course_offering_id') == $offering->id)>
                                    {{ $offering->course->code }} · {{ $offering->course->name }}
                                    · {{ $offering->academic_year }} S{{ $offering->semester }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="title">Resource title</label>
                        <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="description">Description <span class="text-body-secondary">(optional)</span></label>
                        <textarea class="form-control" id="description" name="description" rows="3" maxlength="5000">{{ old('description') }}</textarea>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="resource_type">Resource type</label>
                        <select class="form-select" id="resource_type" name="resource_type" required>
                            <option value="file" @selected(old('resource_type', 'file') === 'file')>Upload a file or image</option>
                            <option value="link" @selected(old('resource_type') === 'link')>Share an HTTPS link</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="status">Publication</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="draft" @selected(old('status', 'draft') === 'draft')>Save as draft</option>
                            <option value="published" @selected(old('status') === 'published')>Publish to enrolled students</option>
                        </select>
                    </div>

                    <div class="col-12" id="fileField">
                        <label class="form-label" for="file">File</label>
                        <input
                            class="form-control"
                            id="file"
                            name="file"
                            type="file"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp"
                            aria-describedby="fileHelp"
                        >
                        <div class="form-text" id="fileHelp">PDF, Word, Excel, or image files; maximum size 20 MB.</div>
                    </div>

                    <div class="col-12 d-none" id="linkField">
                        <label class="form-label" for="external_url">HTTPS link</label>
                        <input
                            class="form-control"
                            id="external_url"
                            name="external_url"
                            type="url"
                            value="{{ old('external_url') }}"
                            maxlength="2048"
                            placeholder="https://example.com/resource"
                        >
                        <div class="form-text">Only secure HTTPS links are accepted.</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
                    <a href="{{ route('learning-resources.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button class="btn btn-primary" type="submit">Save resource</button>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const type = document.getElementById('resource_type');
            const fileField = document.getElementById('fileField');
            const linkField = document.getElementById('linkField');
            const fileInput = document.getElementById('file');
            const linkInput = document.getElementById('external_url');

            const updateFields = () => {
                const isLink = type.value === 'link';
                fileField.classList.toggle('d-none', isLink);
                linkField.classList.toggle('d-none', !isLink);
                fileInput.required = !isLink;
                linkInput.required = isLink;
            };

            type.addEventListener('change', updateFields);
            updateFields();
        })();
    </script>
@endpush
