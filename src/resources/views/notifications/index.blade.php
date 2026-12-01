@extends('sag::layouts.app')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <h1>Notifications</h1>
        </div>
    </section>
    <section class="content">
        <div class="container-fluid">
            <form method="POST" action="{{ route('sag.notifications.prune') }}"
                class="form-inline mb-3" id="sag-notification-prune">
                @csrf
                <label for="sag-prune-days" class="mr-2">Older than</label>
                <select name="days" id="sag-prune-days" class="form-control mr-2">
                    @foreach ($pruneDays as $days)
                        <option value="{{ $days }}" @selected((int) old('days', 30) === $days)>
                            {{ $days }} {{ $days === 1 ? 'day' : 'days' }}
                        </option>
                    @endforeach
                </select>
                <button class="btn btn-outline-danger mr-2" type="submit" name="mode" value="read">
                    Delete read notifications
                </button>
                <button class="btn btn-danger" type="submit" name="mode" value="all">
                    Delete read and unread notifications
                </button>
            </form>
            @error('days')
                <p class="text-danger">{{ $message }}</p>
            @enderror
            @error('mode')
                <p class="text-danger">{{ $message }}</p>
            @enderror
            <div class="card">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Title</th>
                                <th scope="col">Recipient</th>
                                <th scope="col">Created at</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($entries as $entry)
                                @php($recipient = $recipients->get($entry->notifiable_id))
                                <tr>
                                    <td>{{ $entry->data['title'] }}</td>
                                    <td>{{ $recipient ? $recipient->email : 'Admin #' . $entry->notifiable_id }}</td>
                                    <td>{{ $entry->created_at }}</td>
                                    <td>{{ $entry->read_at ? 'Read' : 'Unread' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">No notifications</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($entries->hasPages())
                    <div class="card-footer">{{ $entries->links('pagination::bootstrap-4') }}</div>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('script')
    <script>
        document.getElementById('sag-notification-prune').addEventListener('submit', event => {
            const cutoff = document.getElementById('sag-prune-days').selectedOptions[0].textContent.trim();

            const scope = event.submitter?.value === 'read' ? 'read' : 'read and unread';

            if (!window.confirm(`Permanently delete ${scope} admin notifications older than ${cutoff}?`)) {
                event.preventDefault();
            }
        });
    </script>
@endpush
