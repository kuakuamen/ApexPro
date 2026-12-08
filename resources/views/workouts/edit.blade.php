@extends('layouts.app')

@section('theme', 'light')

@section('content')
    @include('personal.imports._review-notice')
    @include('workouts.partials.editor')
@endsection
