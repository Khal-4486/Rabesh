<?php

namespace App\Http\Requests\Merchant;

use App\Models\Part;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for appending photos to an existing listing (FR-12.3). Each file
 * must be an image; authorize() enforces ownership of the route-bound part.
 */
class AddPartImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Part|null $part */
        $part = $this->route('part');

        return $user !== null
            && $user->isMerchant()
            && $user->isActive()
            && $part instanceof Part
            && $part->merchant_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.required' => 'Please select at least one photo to upload.',
            'images.min' => 'Please select at least one photo to upload.',
            'images.max' => 'You can upload at most 10 photos at once.',
            'images.*.image' => 'Each uploaded file must be an image.',
            'images.*.mimes' => 'Photos must be JPG, PNG, or WebP files.',
            'images.*.max' => 'Each photo must be 5 MB or smaller.',
        ];
    }
}
