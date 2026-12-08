{{-- Cửa sổ thư viện Media cho trình soạn nội dung: gửi id các ảnh đã chọn về action để chèn. --}}
<livewire:curator-panel
    :settings="$settings"
    @insertMedia="callMountedAction({ media: $event.detail[0].media.map((item) => item.id) })"
/>
