import { Head, useForm, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { PermissionRow } from '@/types/identity';

export default function Permissions({
    permissions,
}: {
    permissions: PermissionRow[];
}) {
    const { props } = usePage<{ flash?: { status?: string } }>();
    const initial = permissions.filter((p) => p.granted).map((p) => p.key);
    const form = useForm<{ permissions: string[] }>({ permissions: initial });
    const selected = form.data.permissions;
    const dirty =
        selected.length !== initial.length ||
        selected.some((key) => !initial.includes(key));

    const toggle = (key: string, checked: boolean) => {
        form.setData(
            'permissions',
            checked
                ? [...selected, key]
                : selected.filter((item) => item !== key),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        // Aksi kritis AKS-09: konfirmasi sebelum mengubah hak akses.
        if (
            !window.confirm(
                'Ubah permission role admin? Perubahan berlaku segera untuk semua admin.',
            )
        ) {
            return;
        }

        form.put('/admin/permissions', { preserveScroll: true });
    };

    const error = Object.values(form.errors)[0];

    return (
        <>
            <Head title="Permission admin" />

            <form onSubmit={submit} className="mx-auto max-w-2xl space-y-4">
                <div>
                    <h1 className="text-2xl font-medium md:text-3xl">
                        Permission admin
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Pilih fungsi operasional yang boleh dijalankan admin.
                        Owner selalu memegang semua fungsi. Role, settings,
                        pricing, dan activity log tetap khusus owner.
                    </p>
                </div>

                {props.flash?.status && (
                    <div
                        role="status"
                        className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"
                    >
                        {props.flash.status}
                    </div>
                )}
                {error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                    >
                        {error}
                    </div>
                )}

                <fieldset className="divide-y rounded-2xl border bg-card shadow-card">
                    <legend className="sr-only">Fungsi untuk role admin</legend>
                    {permissions.map((permission) => (
                        <div
                            key={permission.key}
                            className="flex min-h-12 items-center gap-3 px-4 py-3"
                        >
                            <Checkbox
                                id={`perm-${permission.key}`}
                                checked={selected.includes(permission.key)}
                                onCheckedChange={(checked) =>
                                    toggle(permission.key, checked === true)
                                }
                            />
                            <Label
                                htmlFor={`perm-${permission.key}`}
                                className="flex-1 cursor-pointer"
                            >
                                {permission.label}
                                <span className="block font-mono text-xs font-normal text-muted-foreground">
                                    {permission.key}
                                </span>
                            </Label>
                        </div>
                    ))}
                </fieldset>

                <Button type="submit" disabled={!dirty || form.processing}>
                    {form.processing ? 'Menyimpan…' : 'Simpan permission'}
                </Button>
            </form>
        </>
    );
}
