<!-- Review Modal -->
<div class="modal fade" id="reviewModal{{$id}}" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header px-sm-5">
                <h1 class="modal-title fs-5">{{ translate('Submit_a_review') }}</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="reviewForm{{$id}}">
                @csrf
                <div class="modal-body px-sm-5">

                    <!-- Rating -->
                    <div class="form-group mb-4">
                        <label>{{ translate('Rating') }}</label>
                        <div class="d-flex align-items-center gap-1">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="rating-star bi bi-star-fill fs-4 text-muted" data-value="{{ $i }}"></i>
                            @endfor
                        </div>
                        <input type="hidden" name="rating" id="rating{{$id}}" value="0">
                    </div>

                    <!-- Comment -->
                    <div class="form-group mb-4">
                        <label>{{ translate('Your Review Comment') }}</label>
                        <input type="hidden" name="product_id" value="{{ $order_details->product_id }}">
                        <input type="hidden" name="order_id" value="{{ $order_details->order_id }}">
                        <input type="hidden" name="order_detail_id" value="{{ $order_details->id }}">
                        <textarea name="comment" class="form-control" rows="4" placeholder="Leave a comment" maxlength="200"></textarea>
                    </div>

                    <!-- Upload -->
                    <div class="form-group mb-3">
                        <label>{{ translate('Upload Images') }}</label>
                        <input type="file" id="imageUpload{{$id}}" class="form-control" accept="image/*" multiple>
                        <small class="text-muted d-block mt-2">Max 5 images. JPG, PNG, Max 2MB.</small>
                    </div>

                    <!-- Preview -->
                    <div class="d-flex flex-wrap gap-3 mt-2" id="imagePreview{{$id}}"></div>

                </div>
                <div class="modal-footer gap-3 pb-4 px-sm-5">
                    <a href="{{ URL::previous() }}" class="btn btn-secondary m-0" data-bs-dismiss="modal">{{ translate('Back') }}</a>
                    <button type="button" class="btn btn-primary m-0" onclick="submitReviewForm{{$id}}()">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Styles -->
<style>


#imagePreview{{$id}} .img-wrapper {
    position: relative;
    display: inline-block;
}
#imagePreview{{$id}} img {
    height: 80px;
    width: 80px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #ccc;
}
.remove-btn {
    position: absolute;
    top: -5px;
    right: -5px;
    background: red;
    color: white;
    border-radius: 50%;
    border: none;
    font-size: 14px;
    width: 20px;
    height: 20px;
    line-height: 16px;
    text-align: center;
    cursor: pointer;
}
.filename-label {
    font-size: 12px;
    max-width: 80px;
    word-break: break-word;
    text-align: center;
}
</style>

<script>
let selectedRating{{$id}} = 0;
let selectedFiles{{$id}} = [];

document.querySelectorAll(`#reviewModal{{$id}} .rating-star`).forEach(star => {
    star.addEventListener('mouseover', () => highlightStars{{$id}}(star.dataset.value));
    star.addEventListener('mouseout', resetStars{{$id}});
    star.addEventListener('click', () => {
        selectedRating{{$id}} = star.dataset.value;
        document.getElementById('rating{{$id}}').value = selectedRating{{$id}};
        resetStars{{$id}}();
    });
});

function highlightStars{{$id}}(value) {
    document.querySelectorAll(`#reviewModal{{$id}} .rating-star`).forEach(star => {
        star.classList.toggle('hovered', star.dataset.value <= value);
    });
}

function resetStars{{$id}}() {
    document.querySelectorAll(`#reviewModal{{$id}} .rating-star`).forEach(star => {
        star.classList.remove('hovered');
        star.classList.toggle('selected', star.dataset.value <= selectedRating{{$id}});
    });
}

document.getElementById('imageUpload{{$id}}').addEventListener('change', function (event) {
    const files = Array.from(event.target.files);
    
    // Append only if total selected stays ≤ 5
    if ((selectedFiles{{$id}}.length + files.length) > 5) {
        alert("You can upload up to 5 images only.");
        this.value = ''; // Reset file picker
        return;
    }

    files.forEach(file => {
        if (file.type.startsWith('image/')) {
            selectedFiles{{$id}}.push(file);
        }
    });

    renderPreview{{$id}}();
    syncInputFiles{{$id}}();
});

function renderPreview{{$id}}() {
    const preview = document.getElementById('imagePreview{{$id}}');
    preview.innerHTML = '';

    selectedFiles{{$id}}.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function (e) {
            const wrapper = document.createElement('div');
            wrapper.classList.add('img-wrapper');

            const img = document.createElement('img');
            img.src = e.target.result;

            const removeBtn = document.createElement('button');
            removeBtn.classList.add('remove-btn');
            removeBtn.innerHTML = '&times;';
            removeBtn.onclick = function () {
                selectedFiles{{$id}}.splice(index, 1);
                renderPreview{{$id}}();
                syncInputFiles{{$id}}();
            };

            const label = document.createElement('div');
            label.classList.add('filename-label');
            label.innerText = file.name;
            label.hidden = true;

            wrapper.appendChild(img);
            wrapper.appendChild(removeBtn);
            preview.appendChild(wrapper);
            preview.appendChild(label);
        };
        reader.readAsDataURL(file);
    });
}

function syncInputFiles{{$id}}() {
    const dataTransfer = new DataTransfer();
    selectedFiles{{$id}}.forEach(file => dataTransfer.items.add(file));
    document.getElementById('imageUpload{{$id}}').files = dataTransfer.files;
}

function submitReviewForm{{$id}}() {
    debugger;
    const form = document.getElementById('reviewForm{{$id}}');
    const formData = new FormData();

    formData.append('rating', document.getElementById('rating{{$id}}').value);
    formData.append('comment', form.querySelector('[name="comment"]').value);
    formData.append('product_id', form.querySelector('[name="product_id"]').value);
    formData.append('order_id', form.querySelector('[name="order_id"]').value);
    formData.append('order_detail_id', form.querySelector('[name="order_detail_id"]').value);

    selectedFiles{{$id}}.forEach(file => {
        formData.append('fileUpload[]', file);
    });

    fetch("{{ route('review.store') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Thank you!',
                text: 'Your review was submitted successfully.',
                timer: 1500,
                timerProgressBar: true,
                showConfirmButton: false
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: data.message || 'Something went wrong.',
                confirmButtonText: 'OK'
            });
        }

    })
    .catch(error => {
        console.error('Error:', error);
        alert('Something went wrong.');
    });
}
</script>
