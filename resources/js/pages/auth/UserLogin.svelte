<script lang="ts">
    import Login from '@/pages/auth/Login.svelte';

    let {
        status = '',
        canResetPassword = false,
    }: {
        status?: string;
        canResetPassword?: boolean;
    } = $props();
</script>

<Login {status} {canResetPassword} />
