@props(['title' => null, 'description' => null, 'transparent' => false, 'schema' => null, 'image' => null, 'preload' => null, 'preloadSrcset' => null])
@include('layouts.app', ['title' => $title, 'description' => $description, 'transparent' => $transparent, 'schema' => $schema, 'image' => $image, 'preload' => $preload, 'preloadSrcset' => $preloadSrcset, 'slot' => $slot])
