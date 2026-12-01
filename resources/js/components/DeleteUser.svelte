<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogClose,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
        DialogTrigger,
    } from '@/components/ui/dialog';
    import { Label } from '@/components/ui/label';
</script>

<div
    class="overflow-hidden rounded-[24px] border-2 border-[#EF6C4A]/35 bg-white shadow-[0_4px_20px_rgba(239,108,74,0.08)]"
>
    <div class="border-b border-[#EF6C4A]/20 bg-[#FFF5F2] px-6 py-4">
        <div class="flex items-center gap-2.5">
            <span
                class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EF6C4A]/15 text-[#D94E2A]"
            >
                <Trash2 class="size-4" />
            </span>
            <div>
                <h2 class="text-base font-extrabold text-[#B83B1D]">
                    ลบบัญชีผู้ใช้งาน
                </h2>
                <p class="text-xs text-[#8C4A38]">
                    ลบบัญชีและข้อมูลคำขอทั้งหมดของคุณออกจากระบบอย่างถาวร
                </p>
            </div>
        </div>
    </div>

    <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
        <div class="space-y-1 text-xs text-[#6B4A42]">
            <p class="font-bold text-[#B83B1D]">คำเตือนสำคัญ</p>
            <p>
                เมื่อยืนยันการลบบัญชีแล้ว ข้อมูลคำขอรับขยะและที่อยู่ทั้งหมดจะไม่สามารถกู้คืนได้
            </p>
        </div>

        <Dialog>
            <DialogTrigger>
                <button
                    type="button"
                    data-test="delete-user-button"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full border-2 border-[#B83B1D] bg-[#EF6C4A] px-5 py-2.5 text-xs font-extrabold text-white shadow-[0_3px_0_#B83B1D] transition hover:-translate-y-0.5 hover:bg-[#DF5A37] active:translate-y-0"
                >
                    <Trash2 class="size-3.5" />
                    <span>ลบบัญชีผู้ใช้งาน</span>
                </button>
            </DialogTrigger>
            <DialogContent>
                <Form
                    {...ProfileController.destroy.form()}
                    class="space-y-6"
                    options={{ preserveScroll: true }}
                >
                    {#snippet children({ errors, processing })}
                        <div class="space-y-2">
                            <DialogTitle class="text-lg font-extrabold text-[#B83B1D]">
                                ยืนยันการลบบัญชีผู้ใช้งาน?
                            </DialogTitle>
                            <DialogDescription class="text-sm text-slate-600">
                                เมื่อลบบัญชีแล้ว ข้อมูลทั้งหมดของคุณจะถูกลบอย่างถาวร กรุณากรอกรหัสผ่านเพื่อยืนยันการดำเนินการ
                            </DialogDescription>
                        </div>

                        <div class="grid gap-2">
                            <Label for="delete-password" class="text-xs font-semibold text-teal-950">
                                รหัสผ่านของคุณ
                            </Label>
                            <PasswordInput
                                id="delete-password"
                                name="password"
                                placeholder="กรอกรหัสผ่านเพื่อยืนยัน"
                                class="rounded-xl border-teal-200 bg-teal-50/40"
                            />
                            <InputError message={errors.password} />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose>
                                <Button variant="secondary" type="button">ยกเลิก</Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                                data-test="confirm-delete-user-button"
                            >
                                ยืนยันลบบัญชีถาวร
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</div>
