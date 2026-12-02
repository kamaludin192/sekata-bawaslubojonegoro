<script setup lang="ts">
import { computed } from 'vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';
import Alert from '@/Components/ui/Alert.vue';
import { Clock } from 'lucide-vue-next';

const props = defineProps<{
    open: boolean;
    remainingSeconds: number;
}>();

const emit = defineEmits<{
    extend: [];
    logout: [];
}>();

const formattedRemaining = computed(() => {
    const mins = Math.floor(props.remainingSeconds / 60);
    const secs = props.remainingSeconds % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});
</script>

<template>
    <Dialog
        :open="props.open"
        title="Peringatan Batas Sesi Tidak Aktif"
        description="Demi keamanan tata kelola internal, sesi Anda akan otomatis berakhir setelah 60 menit tanpa aktivitas."
        :close-on-esc="false"
    >
        <Alert variant="warning" role="alert">
            <Clock class="h-4 w-4 shrink-0 mt-0.5" />
            <div>
                Sisa waktu sebelum keluar otomatis:
                <strong class="font-mono tabular-nums ml-1">{{ formattedRemaining }}</strong>
            </div>
        </Alert>

        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <Button variant="outline" size="sm" @click="emit('logout')">
                Keluar Sekarang
            </Button>
            <Button variant="default" size="sm" @click="emit('extend')">
                Tetap Masuk (Perpanjang Sesi)
            </Button>
        </div>
    </Dialog>
</template>
