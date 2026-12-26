{{-- kind: main | num | meta | actions. It decides where the cell lands in the compact row. --}}
@props(['kind' => 'meta'])

<td {{ $attributes->class(['v2-cell', 'v2-cell--'.$kind]) }}>{{ $slot }}</td>
