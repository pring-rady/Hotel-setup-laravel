@extends('layouts.app')

@section('header')
<div class="container-fluid page-header mb-5 p-0" style="background-image: url({{ asset('img/carousel-1.jpg') }});">
    <div class="container-fluid page-header-inner py-5">
        <div class="container text-center pb-5">
            <h1 class="display-3 text-white mb-3 animated slideInDown">Bookings</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center text-uppercase">
                    <li class="breadcrumb-item"><a href="{{ route('pages.home') }}">Home</a></li>
                    <li class="breadcrumb-item text-white active" aria-current="page">Bookings</li>
                </ol>
            </nav>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="container-xxl py-5">
    <div class="container">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm mb-5">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0 text-white">Book a Room</h5>
            </div>
            <div class="card-body">
                @if ($roomTypes->isEmpty())
                    <p class="text-muted mb-0">
                        No room types are available yet.
                        <a href="{{ route('room-types.create') }}">Create a room type</a> first.
                    </p>
                @else
                    <form method="POST" action="{{ route('bookings.store') }}" class="row g-3 align-items-end">
                        @csrf
                        <div class="col-md-4">
                            <label for="room_type_id" class="form-label">Room Type</label>
                            <select id="room_type_id" name="room_type_id" class="form-select" required>
                                <option value="">Select a room type</option>
                                @foreach ($roomTypes as $roomType)
                                    <option value="{{ $roomType->id }}" @selected(old('room_type_id') == $roomType->id)>
                                        {{ $roomType->title }} (${{ number_format((float) $roomType->price, 2) }}/night)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="check_in" class="form-label">Check In</label>
                            <input id="check_in" name="check_in" type="date" class="form-control"
                                   value="{{ old('check_in', request('check_in')) }}" min="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-3">
                            <label for="check_out" class="form-label">Check Out</label>
                            <input id="check_out" name="check_out" type="date" class="form-control"
                                   value="{{ old('check_out', request('check_out')) }}" min="{{ now()->addDay()->toDateString() }}" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Book Now</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
            <h6 class="section-title text-center text-primary text-uppercase">Reservations</h6>
            <h2 class="mb-4">
                @if (auth()->user()->isAdmin())
                    All Bookings
                @elseif (auth()->user()->isOwner())
                    Property Bookings
                @else
                    My Bookings
                @endif
            </h2>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Guest</th>
                        <th>Room Type</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Total Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        @php
                            $badgeClass = match ($booking->status) {
                                'approved' => 'bg-success',
                                'declined' => 'bg-danger',
                                'cancelled' => 'bg-secondary',
                                default => 'bg-warning text-dark',
                            };
                            $canManage = auth()->user()->isAdmin() || $booking->roomType?->owner_id === auth()->id();
                            $canCancel = ($booking->user_id === auth()->id() || auth()->user()->isAdmin()) && in_array($booking->status, ['pending', 'approved'], true);
                        @endphp
                        <tr>
                            <td>{{ $booking->id }}</td>
                            <td>{{ $booking->user?->name }}</td>
                            <td>{{ $booking->roomType?->title }}</td>
                            <td>{{ $booking->check_in->format('Y-m-d') }}</td>
                            <td>{{ $booking->check_out->format('Y-m-d') }}</td>
                            <td>${{ number_format((float) $booking->total_price, 2) }}</td>
                            <td>
                                <span class="badge {{ $badgeClass }} text-uppercase">
                                    {{ $booking->status }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-2 flex-wrap">
                                    @if ($canManage && $booking->status === 'pending')
                                        <form method="POST" action="{{ route('bookings.approve', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('bookings.decline', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-danger">Decline</button>
                                        </form>
                                    @endif

                                    @if ($canCancel)
                                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Cancel</button>
                                        </form>
                                    @endif

                                    @if (! ($canManage && $booking->status === 'pending') && ! $canCancel)
                                        <span class="text-muted small">No actions</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No bookings found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
