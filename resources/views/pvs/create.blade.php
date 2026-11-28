<x-app-layout title="Nouveau PV">
    <x-page-header title="Nouveau procès-verbal" />
    @include('pvs._form', ['action' => route('pvs.store'), 'method' => null])
</x-app-layout>
