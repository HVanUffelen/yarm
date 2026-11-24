@foreach(app(\Yarm\Yarm\Services\ExtensionRegistry::class)->views($slot) as $extensionView)
    @include($extensionView)
@endforeach
