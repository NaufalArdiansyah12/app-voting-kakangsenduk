export const categories = ['Kakang', 'Senduk'];

export const paymentStatuses = {
    pending: 'Menunggu pembayaran',
    paid: 'Pembayaran berhasil',
    expired: 'Pembayaran kedaluwarsa',
    failed: 'Pembayaran gagal',
    refunded: 'Pembayaran dikembalikan',
};

const indonesiaDate = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long', timeStyle: 'short', timeZone: 'Asia/Jakarta',
});

const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

export const formatRupiah = (value) => rupiah.format(value);
export const formatNumber = (value) => number.format(value);
export const formatSchedule = (value) => `${indonesiaDate.format(new Date(value))} WIB`;
export const formatBirthDate = (value) => new Intl.DateTimeFormat('id-ID', { dateStyle: 'long', timeZone: 'UTC' }).format(new Date(value));
export const urlPath = (value) => new URL(value, window.location.origin).pathname;

export function periodLabel(period) {
    return {
        terbuka: 'Voting dibuka',
        belum_dimulai: 'Belum dimulai',
        tertutup: 'Voting ditutup',
        berakhir: 'Voting berakhir',
    }[period?.fase] ?? 'Belum dijadwalkan';
}

export function voteUrl(contestant) {
    return contestant ? `/voting?kontestan=${encodeURIComponent(contestant.id)}` : '/voting';
}
