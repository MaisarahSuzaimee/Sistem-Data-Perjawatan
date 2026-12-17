<div class="space-y-3">
    <p class="text-sm text-gray-600 dark:text-gray-300">
        Terdapat pegawai baharu yang telah dipindahkan ke PTJ anda.
    </p>

    <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 dark:divide-gray-700 dark:border-gray-700">
        @foreach ($transfers as $transfer)
            <li class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $transfer['nama'] }}
                        @if (filled($transfer['nokp']))
                            <span class="font-normal text-gray-500">({{ $transfer['nokp'] }})</span>
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ $transfer['body'] }}
                    </p>
                </div>

                @if (filled($transfer['url']))
                    <a
                        href="{{ $transfer['url'] }}"
                        class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400"
                    >
                        Lihat Pegawai
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
</div>
