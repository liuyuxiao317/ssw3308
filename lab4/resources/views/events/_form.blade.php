<form class="row g-3" method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="col-md-8">
        <label for="title" class="form-label">Title</label>
        <input id="title" name="title" type="text" value="{{ old('title', $event->title) }}"
               class="form-control @error('title') is-invalid @enderror" required>
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="category" class="form-label">Category</label>
        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
            @foreach (['Sports', 'Technology', 'Academic', 'Culture'] as $category)
                <option value="{{ $category }}" @selected(old('category', $event->category) === $category)>
                    {{ $category }}
                </option>
            @endforeach
        </select>
        @error('category')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="4"
                  class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $event->description) }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="starts_at" class="form-label">Starts at</label>
        <input id="starts_at" name="starts_at" type="datetime-local"
               value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}"
               class="form-control @error('starts_at') is-invalid @enderror" required>
        @error('starts_at')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="venue" class="form-label">Venue</label>
        <input id="venue" name="venue" type="text" value="{{ old('venue', $event->venue) }}"
               class="form-control @error('venue') is-invalid @enderror" required>
        @error('venue')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-2">
        <label for="capacity" class="form-label">Capacity</label>
        <input id="capacity" name="capacity" type="number" min="1" max="1000"
               value="{{ old('capacity', $event->capacity) }}"
               class="form-control @error('capacity') is-invalid @enderror" required>
        @error('capacity')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-2">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach (['draft', 'open', 'closed'] as $status)
                <option value="{{ $status }}" @selected(old('status', $event->status) === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary" type="submit">
            {{ $method === 'POST' ? 'Create event' : 'Save changes' }}
        </button>
        <a class="btn btn-outline-secondary" href="{{ route('events.index') }}">Cancel</a>
    </div>
</form>
