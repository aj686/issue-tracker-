<div class="space-y-4">
    @if($images->count() > 0)
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
            @foreach($images as $image)
                <div class="relative group">
                    <a href="{{ Storage::url($image->image_path) }}"
                       target="_blank"
                       class="block aspect-square overflow-hidden rounded-lg border-2 border-gray-200 dark:border-gray-700 hover:border-primary-500 dark:hover:border-primary-400 transition-all duration-200 hover:shadow-lg">
                        <img src="{{ Storage::url($image->image_path) }}"
                             alt="Image {{ $image->upload_order }}"
                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-200"
                             loading="lazy">
                    </a>
                    <div class="absolute top-2 left-2 bg-black/70 text-white px-2 py-1 rounded text-xs font-semibold">
                        #{{ $image->upload_order }}
                    </div>
                    <a href="{{ Storage::url($image->image_path) }}"
                       download
                       class="absolute top-2 right-2 bg-black/70 hover:bg-black/90 text-white p-2 rounded opacity-0 group-hover:opacity-100 transition-opacity">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="text-center text-sm text-gray-600 dark:text-gray-400 mt-4 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <p class="font-semibold">{{ $images->count() }} image(s) total</p>
            <p class="text-xs mt-1">Click any image to open in new tab • Hover for download button</p>
        </div>
    @else
        <div class="text-center py-12 text-gray-500 dark:text-gray-400">
            <svg class="w-16 h-16 mx-auto mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
            <p class="text-lg font-semibold">No images uploaded yet</p>
        </div>
    @endif
</div>
