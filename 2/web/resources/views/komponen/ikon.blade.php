<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($nama)
@case('toko')<path d="M4 4h16l1 5a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0zM5 12v8h14v-8M10 20v-5h4v5"/>@break
@case('keranjang')<path d="M3 9h18l-2 11H5zM8 9l3-6M16 9l-3-6M9 13v3M15 13v3"/>@break
@case('nota')<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM9 8h6M9 12h6"/>@break
@case('lonceng')<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/>@break
@case('orang')<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6 8-6s8 2 8 6"/>@break
@case('kelompok')<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.8 2.8-5.5 6.5-5.500s6.5 1.7 6.5 5.500M15.5 4.800a3.5 3.5 0 0 1 0 6.400M18 14.800c2.2.7 3.5 2.3 3.5 5.2"/>@break
@case('rumah')<path d="m3 11 9-7 9 7M5.5 9.500V20h13V9.500M10 20v-6h4v6"/>@break
@case('hati')<path d="M12 20.500S3.5 15.5 3.5 9.300A4.6 4.6 0 0 1 12 6.800a4.6 4.6 0 0 1 8.5 2.500c0 6.2-8.5 11.2-8.5 11.200z"/>@break
@case('batang')<path d="M4 20h16M7 20v-7M12 20V5M17 20v-10"/>@break
@case('cari')<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>@break
@case('balik')<path d="m15 5-7 7 7 7"/>@break
@case('mangkuk')@case('makanan')<path d="M3 11h18a9 9 0 0 1-6 8.5V21H9v-1.5A9 9 0 0 1 3 11zM8 7c0-1.5 1.5-1.5 1.5-3M13 7c0-1.5 1.5-1.5 1.5-3"/>@break
@case('minuman')<path d="M6 8h12l-1.5 13h-9zM4.5 8h15M12 8l1.5-6H17M7 13h10"/>@break
@case('camilan')<path d="M5 10h14l-2 11H7zM7 10l-1-4 3-1 1 5M10 8l1-5 3 .5-.5 6.5M14 8l3-3 2 2-2 3"/>@break
@endswitch
</svg>
