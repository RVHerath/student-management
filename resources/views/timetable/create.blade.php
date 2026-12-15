@extends('layouts.app')

@section('title', 'Add Timetable Entry')
@section('page-title', 'Schedule a lecture')
@section('page-description', 'Allocate a classroom and time without conflicting with the program or lecturer schedule.')
@section('page-action')<a href="{{ route('timetable.index') }}" class="btn btn-outline-secondary">Back to timetable</a>@endsection

@section('content')
    <section class="module-form-card">
        <form action="{{ route('timetable.store') }}" method="POST">
            @csrf
            <div class="module-form-heading"><span class="form-mark">07</span><div><h2>Lecture details</h2><p>Scheduling checks cover room, lecturer, and degree-program conflicts in the same term.</p></div></div>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="course_offering_id">Course offering</label>
                    <select class="form-select" name="course_offering_id" id="course_offering_id" required>
                        <option value="">Select an open offering</option>
                        @foreach($offerings as $offering)<option value="{{ $offering->id }}" @selected(old('course_offering_id') == $offering->id)>{{ $offering->course->code }} · {{ $offering->degreeProgram->code }} · {{ $offering->academic_year }} Semester {{ $offering->semester }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label" for="weekday">Day</label><select class="form-select" name="weekday" id="weekday" required>@foreach($weekdays as $index => $day)<option value="{{ $index }}" @selected(old('weekday') == $index)>{{ $day }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label" for="starts_at">Start time</label><input class="form-control" type="time" name="starts_at" id="starts_at" value="{{ old('starts_at') }}" required></div>
                <div class="col-md-4"><label class="form-label" for="ends_at">End time</label><input class="form-control" type="time" name="ends_at" id="ends_at" value="{{ old('ends_at') }}" required></div>
                <div class="col-md-6"><label class="form-label" for="room">Classroom</label><input class="form-control" name="room" id="room" value="{{ old('room') }}" maxlength="100" placeholder="e.g. Science Block · Room 204" required></div>
            </div>
            <div class="module-form-actions"><a href="{{ route('timetable.index') }}" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary px-4">Add to timetable</button></div>
        </form>
    </section>
@endsection
