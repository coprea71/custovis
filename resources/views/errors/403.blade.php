@extends('errors.layout')
@section('title', 'Kein Zugriff')
{{-- Gate and permission failures carry English framework texts. --}}
@section('message', in_array($exception->getMessage(), ['', 'This action is unauthorized.', 'User does not have the right permissions.'], true) ? 'Für diese Seite fehlt Ihnen die Berechtigung.' : $exception->getMessage())
