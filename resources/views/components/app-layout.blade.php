@props(['title' => null, 'description' => null, 'transparent' => false, 'schema' => null, 'image' => null])
@include('layouts.app', ['title' => $title, 'description' => $description, 'transparent' => $transparent, 'schema' => $schema, 'image' => $image, 'slot' => $slot])
