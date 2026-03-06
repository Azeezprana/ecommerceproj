@if ($documents && $documents->documents != null)
    <div class="card mb-2">
        <div class="card-header">
            <h6 class="mb-0">{{ $title }}</h6>
        </div>
        <div class="card-body">
            <div class="gallery grid-gallery d-flex flex-wrap gap-3">
                @foreach (json_decode($documents->documents, true) ?? [] as $file)
                    @php
                        $filePath = asset('storage/app/public/refund/' . $file);
                        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                        $imageExtensions = ['jpg','jpeg','png','gif','bmp','tiff','webp'];
                    @endphp
        
                    <div class="text-center" style="width: 120px;">
                        @if(in_array($extension, $imageExtensions))
                            <a href="{{ $filePath }}" target="_blank">
                                <img src="{{ $filePath }}" alt="Attachment"
                                     class="img-thumbnail"
                                     style="width: 100px; height: 100px; object-fit: cover;">
                            </a>
                        @else
                            <a href="{{ $filePath }}" target="_blank" download>
                                <div class="border rounded d-flex flex-column align-items-center justify-content-center p-2"
                                     style="width: 100px; height: 100px;">
                                    @switch($extension)
                                        @case('pdf')
                                            <i class="fas fa-file-pdf fa-2x text-danger"></i>
                                            @break
                                        @case('doc') @case('docx')
                                            <i class="fas fa-file-word fa-2x text-primary"></i>
                                            @break
                                        @case('xls') @case('xlsx') @case('csv')
                                            <i class="fas fa-file-excel fa-2x text-success"></i>
                                            @break
                                        @default
                                            <i class="fas fa-file-alt fa-2x text-muted"></i>
                                    @endswitch
                                    <small class="mt-1 text-truncate" title="{{ $file }}">
                                        {{ \Illuminate\Support\Str::limit($file, 12) }}
                                    </small>
                                </div>
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    
    
@endif
