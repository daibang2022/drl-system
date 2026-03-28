@extends('layouts.app')

@section('content')
<div class="container">

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <h4>Phân quyền cho: {{ $user->full_name }}</h4>

    <form method="POST" action="{{ route('users.assign-position-type.update', $user->id) }}">
        @csrf

        <div class="mb-3">
            <label for="position_type_id" class="form-label">Cấp phân quyền</label>
            <select
                name="position_type_id"
                id="position_type_id"
                class="form-select @error('position_type_id') is-invalid @enderror"
            >
                <option value="">Chọn cấp phân quyền</option>
                @foreach($positionTypes as $type)
                    <option value="{{ $type->id }}"
                        {{ old('position_type_id', $user->position_type_id) == $type->id ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
            @error('position_type_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        {{-- NÚT PHÂN QUYỀN — luôn hiển thị --}}
        <button type="submit" class="btn btn-primary">
            Phân quyền
        </button>
        <a href="{{ url()->previous() }}" class="btn btn-secondary">Hủy</a>
    </form>
</div>
@endsection
