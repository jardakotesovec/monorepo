<p>Half a sentence of the {{ $place }}</p>
<x-reveal>
    @php(throw new RuntimeException("in the view of a $place"))
</x-reveal>
