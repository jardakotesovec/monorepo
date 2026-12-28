<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Orcid\RemoveOrcid;
use App\Files\ProfileImages;
use App\Http\Requests\Me\ProfileImageRequest;
use App\Http\Requests\Me\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/** What the signed-in user tells about themselves. */
final readonly class ProfileController
{
    public function __construct(private ProfileImages $images) {}

    /** The own name, address and public profile. */
    public function show(Request $request, Journal $journal): ProfileResource
    {
        return $this->describe($request->user());
    }

    public function update(UpdateProfileRequest $request, Journal $journal): ProfileResource
    {
        $user = $request->user();
        $user->patch($request->changes())->save();

        return $this->describe($user);
    }

    /** A picture in JPEG, PNG or GIF. A large one is scaled down. */
    public function storeImage(ProfileImageRequest $request, Journal $journal): ProfileResource
    {
        if (! $this->images->save($request->user(), $request->upload())) {
            throw ValidationException::withMessages(['uploadId' => __('account.imageNotUsable')]);
        }

        return $this->describe($request->user());
    }

    public function destroyImage(Request $request, Journal $journal): Response
    {
        $this->images->delete($request->user());

        return response()->noContent();
    }

    /** What was added to the record at ORCID stays there. */
    public function destroyOrcid(Request $request, Journal $journal, RemoveOrcid $remove): Response
    {
        $remove->handle($request->user(), $journal, $request->user());

        return response()->noContent();
    }

    private function describe(User $user): ProfileResource
    {
        return new ProfileResource($user->load(['invitations' => fn ($query) => $query->open()]));
    }
}
