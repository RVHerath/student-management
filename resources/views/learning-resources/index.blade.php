@extends('layouts.app')

@section('title', 'Learning Resources')
@section('page-title', 'Learning resources')
@section('page-description', 'Course files, images, and links shared with your class.')

@section('page-action')
    @if($canManage)
        <a href="{{ route('learning-resources.create') }}" class="btn btn-primary">Add resource</a>
    @endif
@endsection

@section('content')
    <div class="row g-4">
        @forelse($resources as $resource)
            <div class="col-12 col-md-6 col-xl-4">
                <article class="card h-100 border-0 shadow-sm">
                    @if($resource->status === 'published' && $resource->resource_type === 'file' && str_starts_with((string) $resource->mime_type, 'image/'))
                        @php
                            $imageUrl = asset('storage/'.$resource->file_path);
                        @endphp
                        <a href="{{ $imageUrl }}" target="_blank" rel="noopener noreferrer">
                            <img
                                src="{{ $imageUrl }}"
                                class="card-img-top"
                                alt="{{ $resource->title }}"
                                loading="lazy"
                                style="height: 220px; object-fit: cover;"
                            >
                        </a>
                    @elseif($resource->status === 'published' && $resource->resource_type === 'file' && $resource->mime_type === 'application/pdf')
                        <iframe
                            src="{{ route('learning-resources.preview', $resource) }}"
                            title="Preview of {{ $resource->title }}"
                            class="w-100 border-0"
                            style="height: 320px;"
                            loading="lazy"
                        ></iframe>
                    @endif
                    <div class="card-body d-flex flex-column">
                        <p class="small text-primary fw-semibold mb-2">
                            {{ $resource->courseOffering->course->code }}
                            · {{ $resource->courseOffering->course->name }}
                        </p>
                        <h2 class="h5 card-title">{{ $resource->title }}</h2>
                        @if($resource->status === 'draft')
                            <span class="badge text-bg-secondary align-self-start mb-2">Draft</span>
                        @endif
                        @if($resource->description)
                            <p class="card-text text-body-secondary">{{ $resource->description }}</p>
                        @endif
                        <p class="small text-body-secondary mt-auto mb-3">
                            Shared by {{ $resource->creator->name }}
                        </p>
                        @if($resource->resource_type === 'link')
                            <a class="btn btn-outline-primary" href="{{ $resource->external_url }}" target="_blank" rel="noopener noreferrer">
                                Open resource
                            </a>
                        @elseif(str_starts_with((string) $resource->mime_type, 'image/'))
                            <div class="d-flex gap-2">
                                <a class="btn btn-outline-primary" href="{{ asset('storage/'.$resource->file_path) }}" target="_blank" rel="noopener noreferrer">
                                    View image
                                </a>
                                <a class="btn btn-primary" href="{{ asset('storage/'.$resource->file_path) }}" download="{{ $resource->original_filename ?: 'learning-resource-image' }}">
                                    Download image
                                </a>
                            </div>
                        @elseif($resource->mime_type === 'application/pdf')
                            <a class="btn btn-outline-primary" href="{{ route('learning-resources.preview', $resource) }}" target="_blank" rel="noopener noreferrer">
                                Open PDF
                            </a>
                        @else
                            <a class="btn btn-outline-primary" href="{{ route('learning-resources.file', $resource) }}">
                                Download {{ $resource->original_filename }}
                            </a>
                        @endif
                        @if($resource->status === 'draft' && $canManage)
                            <form action="{{ route('learning-resources.publish', $resource) }}" method="POST" class="mt-2">
                                @csrf
                                <button class="btn btn-primary w-100" type="submit">Publish to enrolled students</button>
                            </form>
                        @endif
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-5 text-center">
                        <h2 class="h5">No learning resources yet</h2>
                        <p class="text-body-secondary mb-0">Published resources for your courses will appear here.</p>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $resources->links() }}</div>
@endsection
