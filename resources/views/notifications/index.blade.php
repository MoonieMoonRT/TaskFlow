@extends('layouts.app')

@section('title', 'Notifications')
@section('header', 'Notifications')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('notifications.index') }}"
               class="px-3.5 py-1.5 rounded-xl text-sm font-medium border {{ request('filter') !== 'unread' ? 'bg-note-yellow border-amber-300 text-ink font-semibold' : 'bg-surface border-line text-muted hover:text-ink' }}">
                All
            </a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
               class="px-3.5 py-1.5 rounded-xl text-sm font-medium border {{ request('filter') === 'unread' ? 'bg-note-pink border-rose-300 text-ink font-semibold' : 'bg-surface border-line text-muted hover:text-ink' }}">
                Unread ({{ $unreadCount }})
            </a>
        </div>

        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-surface border border-line text-sm font-medium text-ink hover:bg-paper cursor-pointer">
                    Mark all as read
                </button>
            </form>
        @endif
    </div>

    <div class="bg-surface border border-line rounded-2xl divide-y divide-line overflow-hidden">
        @forelse($notifications as $notification)
            @php
                $isUnread = $notification->read_at === null;
                $data = $notification->data;
            @endphp
            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $isUnread ? 'bg-note-yellow/25' : '' }}">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        @if($isUnread)
                            <span class="w-2 h-2 rounded-full bg-accent shrink-0" aria-label="Unread"></span>
                        @endif
                        <h3 class="text-sm font-semibold text-ink">{{ $data['title'] ?? 'Notification' }}</h3>
                        <span class="text-xs text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-sm text-muted">{{ $data['message'] ?? '' }}</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if(!empty($data['url']))
                        <form method="POST" action="{{ route('notifications.read', ['id' => $notification->id, 'follow' => 1]) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-accent text-white text-xs font-semibold hover:bg-accent-hover transition cursor-pointer">
                                Open
                            </button>
                        </form>
                    @endif
                    @if($isUnread)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-paper border border-line text-xs font-medium text-ink hover:bg-stone-200/60 transition cursor-pointer">
                                Mark read
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-10 text-center">
                <p class="text-sm font-medium text-ink">You are all caught up!</p>
                <p class="mt-1 text-xs text-muted">Notifications for invitations, task assignments, and reviews will appear here.</p>
            </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
