@extends('layouts.app')

@section('title', 'Manage Users - ' . ucfirst($role))

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-6">
            <h2>Manage Users - {{ ucfirst($role) }}</h2>
        </div>
        <div class="col-6 text-end">
            <a href="{{ route('admin.users.export', $role) }}" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetUserForm()">
                <i class="fas fa-plus"></i> Add User
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <span class="badge bg-{{ $user->role == 'admin' ? 'danger' : 'info' }}">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td>{{ $user->created_at->format('d M Y') }}</td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editUser({{ $user }})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                @if($role == 'staff')
                                <button class="btn btn-sm btn-info" onclick="resetPassword({{ $user->id }})">
                                    <i class="fas fa-key"></i> Reset Password
                                </button>
                                @endif
                                <button class="btn btn-sm btn-danger" onclick="deleteConfirm('{{ route('admin.users.destroy', $user->id) }}', '{{ $user->name }}')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Add/Edit User -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="userForm">
                @csrf
                <input type="hidden" id="user_id" name="user_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-control" id="role" name="role" required>
                            <option value="admin">Admin</option>
                            <option value="staff">Staff</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3" id="password_field" style="display:none;">
                        <label for="new_password" class="form-label">New Password (Optional)</label>
                        <input type="password" class="form-control" id="new_password" name="new_password">
                        <div class="invalid-feedback"></div>
                        <small class="text-muted">Leave empty to keep current password</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function resetUserForm() {
        $('#userForm')[0].reset();
        $('#user_id').val('');
        $('#userModalTitle').text('Add User');
        $('#password_field').hide();
        $('.is-invalid').removeClass('is-invalid');
    }

    function editUser(user) {
        resetUserForm();
        $('#user_id').val(user.id);
        $('#name').val(user.name);
        $('#email').val(user.email);
        $('#role').val(user.role);
        $('#password_field').show();
        $('#userModalTitle').text('Edit User');
        $('#userModal').modal('show');
    }

    function resetPassword(userId) {
        Swal.fire({
            title: 'Reset Password?',
            text: "Password akan direset sesuai aturan default!",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Reset!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/admin/users/${userId}/reset-password`,
                    type: 'POST',
                    success: function(response) {
                        Swal.fire({
                            title: 'Password Reset!',
                            text: `Password baru: ${response.password}`,
                            icon: 'success',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            }
        });
    }

    $('#userForm').on('submit', function(e) {
        e.preventDefault();
        const id = $('#user_id').val();
        const url = id ? `/admin/users/${id}` : '/admin/users';
        const method = id ? 'PUT' : 'POST';
        const formData = $(this).serialize();

        $.ajax({
            url: url,
            type: method,
            data: formData,
            success: function(response) {
                if (response.password) {
                    Swal.fire({
                        title: 'User Created!',
                        text: `Password: ${response.password}`,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    showNotification(response.message);
                    $('#userModal').modal('hide');
                    setTimeout(() => location.reload(), 2000);
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    for (let key in errors) {
                        $(`#${key}`).addClass('is-invalid');
                        $(`#${key}`).siblings('.invalid-feedback').text(errors[key][0]);
                    }
                } else {
                    showNotification(xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
                }
            }
        });
    });
</script>
@endpush