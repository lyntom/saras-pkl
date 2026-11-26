@once
<script>
    window.formPengguna = function (data) {
        return {
            ...data,
            get mendukungStatus() { return this.roleVariants.includes(this.role); },
            get wajibBidang() { return ['kepala_bidang', 'kepala_sub_bagian', 'sekretaris', 'jafung', 'staf'].includes(this.role); },
            get subBagianTerpilih() { return this.subBagians.find(sb => String(sb.id) === String(this.subBagianId)); },
            get tampilSubBagian() { return this.role === 'kepala_sub_bagian' || this.subBagians.some(sb => String(sb.bidang_id) === String(this.bidangId)); },
            get jabatanPreview() {
                let nama = this.roleLabels[this.role] || '';
                const bidang = this.bidangs.find(b => String(b.id) === String(this.bidangId));
                if (this.role === 'kepala_sub_bagian' && this.subBagianTerpilih) nama += ' ' + this.subBagianTerpilih.nama_sub_bagian;
                else if (['kepala_bidang', 'jafung', 'staf'].includes(this.role) && bidang) nama += ' ' + bidang.nama_bidang;
                const prefix = this.mendukungStatus ? ({ plt: 'Plt. ', plh: 'Plh. ' }[this.statusJabatan] || '') : '';
                return nama ? prefix + nama : '';
            },
            ubahRole() {
                if (!this.mendukungStatus) this.statusJabatan = 'definitif';
                if (this.role === 'sekretaris') {
                    this.bidangId = String(this.sekretariatId || '');
                    this.subBagianId = '';
                }
                if (this.role === 'kepala_bidang' && String(this.bidangId) === String(this.sekretariatId)) {
                    this.bidangId = '';
                    this.subBagianId = '';
                }
            },
            ubahBidang() {
                if (this.subBagianTerpilih && String(this.subBagianTerpilih.bidang_id) !== String(this.bidangId)) this.subBagianId = '';
            },
            ubahSubBagian() {
                if (this.subBagianTerpilih) this.bidangId = String(this.subBagianTerpilih.bidang_id);
            },
            init() { this.ubahRole(); },
        };
    };
</script>
@endonce
