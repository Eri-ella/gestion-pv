<x-app-layout title="Modifier le PV">
    <x-page-header :title="'Modifier ' . $pv->reference" />
    @include('pvs._form', ['action' => route('pvs.update', $pv), 'method' => 'PUT'])
</x-app-layout>
