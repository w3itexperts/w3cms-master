@forelse ($mostActiveAuthors as $author)
    @php $initials = strtoupper(substr($author->name, 0, 2)); @endphp
    <tr>
        <td>{{ $loop->iteration }}</td>
        <td><span class="w3dash-author-avatar me-1">{{ $initials }}</span>{{ $author->name }}</td>
        <td>{{ $author->w3apps_count ?? 0 }}</td>
        <td>—</td>
        <td>—</td>
    </tr>
@empty
    <tr><td colspan="5" class="text-muted text-center py-2">No authors yet.</td></tr>
@endforelse