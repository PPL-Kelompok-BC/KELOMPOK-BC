<h1>Kelola Freeze Streak</h1>
@foreach($streakFreezes as $freeze)
    <p>{{ $freeze->freeze_date->format('Y-m-d') }} - {{ $freeze->reason }} - {{ $freeze->marker?->name }}</p>
@endforeach
