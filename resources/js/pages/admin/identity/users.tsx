import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type InternalUser = {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'owner';
    role_label: string;
    status: 'active' | 'inactive' | 'locked';
    status_label: string;
    two_factor_enabled: boolean;
    is_self: boolean;
    created_at_display: string | null;
};

type RoleOption = { value: string; label: string };

const selectClass = 'h-11 w-full rounded-md border bg-background px-3 text-sm';

function CreateUserForm({ roles }: { roles: RoleOption[] }) {
    const form = useForm({
        name: '',
        email: '',
        role: 'admin',
        password: '',
        reason: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (
            !window.confirm(
                `Buat akun ${form.data.role} untuk ${form.data.email}? Akun langsung bisa mengakses dashboard admin sesuai role.`,
            )
        ) {
            return;
        }
        form.post('/admin/users', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <form
            onSubmit={submit}
            className="space-y-3 rounded-2xl border bg-card p-4 shadow-card"
        >
            <h2 className="font-medium">Tambah pengguna internal</h2>
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="space-y-1">
                    <Label htmlFor="new_name">Nama</Label>
                    <Input
                        id="new_name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="space-y-1">
                    <Label htmlFor="new_email">Email</Label>
                    <Input
                        id="new_email"
                        type="email"
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                        required
                    />
                    <InputError message={form.errors.email} />
                </div>
                <div className="space-y-1">
                    <Label htmlFor="new_role">Role</Label>
                    <select
                        id="new_role"
                        value={form.data.role}
                        onChange={(e) => form.setData('role', e.target.value)}
                        className={selectClass}
                    >
                        {roles.map((role) => (
                            <option key={role.value} value={role.value}>
                                {role.label}
                            </option>
                        ))}
                    </select>
                    <InputError message={form.errors.role} />
                </div>
                <div className="space-y-1">
                    <Label htmlFor="new_password">Kata sandi awal</Label>
                    <Input
                        id="new_password"
                        type="password"
                        autoComplete="new-password"
                        value={form.data.password}
                        onChange={(e) =>
                            form.setData('password', e.target.value)
                        }
                        required
                    />
                    <InputError message={form.errors.password} />
                </div>
                <div className="space-y-1 sm:col-span-2">
                    <Label htmlFor="new_reason">Alasan</Label>
                    <Input
                        id="new_reason"
                        value={form.data.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                        placeholder="Mis. admin operasional baru"
                        required
                    />
                    <InputError message={form.errors.reason} />
                </div>
            </div>
            <Button type="submit" disabled={form.processing}>
                {form.processing ? 'Menyimpan…' : 'Buat akun'}
            </Button>
        </form>
    );
}

function UserRow({ user, roles }: { user: InternalUser; roles: RoleOption[] }) {
    const form = useForm({
        role: user.role,
        status: user.status === 'locked' ? 'active' : user.status,
        reason: '',
    });
    const errors = form.errors as Record<string, string | undefined>;
    const dirty =
        user.status === 'locked' ||
        form.data.role !== user.role ||
        form.data.status !== user.status;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (
            !window.confirm(
                `Ubah ${user.name} menjadi ${form.data.role} (${form.data.status === 'active' ? 'aktif' : 'nonaktif'})? Sesi login pengguna ini akan dicabut.`,
            )
        ) {
            return;
        }
        form.patch(`/admin/users/${user.id}`, {
            preserveScroll: true,
            onSuccess: () => form.reset('reason'),
        });
    };

    return (
        <li className="space-y-3 rounded-2xl border bg-card p-4 shadow-card">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <p className="truncate font-medium">
                        {user.name}
                        {user.is_self && (
                            <span className="text-muted-foreground">
                                {' '}
                                (Anda)
                            </span>
                        )}
                    </p>
                    <p className="truncate text-sm text-muted-foreground">
                        {user.email}
                    </p>
                </div>
                <div className="flex gap-1 text-xs">
                    <span className="rounded-full bg-muted px-2 py-1 font-medium">
                        {user.role_label}
                    </span>
                    <span className="rounded-full bg-muted px-2 py-1 font-medium">
                        {user.status_label}
                    </span>
                    <span className="rounded-full bg-muted px-2 py-1 font-medium">
                        {user.two_factor_enabled ? 'TOTP aktif' : 'TOTP belum'}
                    </span>
                </div>
            </div>
            {user.is_self ? (
                <p className="text-xs text-muted-foreground">
                    Role dan status akun Anda sendiri tidak dapat diubah dari
                    sini.
                </p>
            ) : (
                <form
                    onSubmit={submit}
                    className="grid gap-2 sm:grid-cols-[1fr_1fr_2fr_auto] sm:items-end"
                >
                    <div className="space-y-1">
                        <Label htmlFor={`role_${user.id}`}>Role</Label>
                        <select
                            id={`role_${user.id}`}
                            value={form.data.role}
                            onChange={(e) =>
                                form.setData(
                                    'role',
                                    e.target.value as InternalUser['role'],
                                )
                            }
                            className={selectClass}
                        >
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="space-y-1">
                        <Label htmlFor={`status_${user.id}`}>Status</Label>
                        <select
                            id={`status_${user.id}`}
                            value={form.data.status}
                            onChange={(e) =>
                                form.setData(
                                    'status',
                                    e.target.value as 'active' | 'inactive',
                                )
                            }
                            className={selectClass}
                        >
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                    <div className="space-y-1">
                        <Label htmlFor={`reason_${user.id}`}>Alasan</Label>
                        <Input
                            id={`reason_${user.id}`}
                            value={form.data.reason}
                            onChange={(e) =>
                                form.setData('reason', e.target.value)
                            }
                            required
                        />
                    </div>
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={!dirty || form.processing}
                    >
                        Simpan
                    </Button>
                    <div className="sm:col-span-4">
                        <InputError
                            message={
                                errors[`user_${user.id}`] ??
                                errors.reason ??
                                errors.role ??
                                errors.status
                            }
                        />
                    </div>
                </form>
            )}
        </li>
    );
}

export default function InternalUsers({
    users,
    roles,
}: {
    users: InternalUser[];
    roles: RoleOption[];
}) {
    return (
        <>
            <Head title="Pengguna internal" />
            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Pengguna internal
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Akun admin dan owner. Perubahan role atau status
                        mencabut sesi pengguna dan tercatat di log aktivitas.
                        Owner aktif terakhir tidak dapat diturunkan.
                    </p>
                </div>

                <CreateUserForm roles={roles} />

                {users.length === 0 ? (
                    <div className="rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Belum ada pengguna internal.
                    </div>
                ) : (
                    <ul className="space-y-2">
                        {users.map((user) => (
                            <UserRow
                                key={`${user.id}-${user.role}-${user.status}`}
                                user={user}
                                roles={roles}
                            />
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
