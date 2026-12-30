<?php

namespace Pkp\Core\Http\Controllers\Api\Me;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Actions\Orcid\RemoveOrcid;
use Pkp\Core\Files\ProfileImages;
use Pkp\Core\Http\Requests\Me\ProfileImageRequest;
use Pkp\Core\Http\Requests\Me\UpdateProfileRequest;
use Pkp\Core\Http\Resources\ProfileResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** What the signed-in user tells about themselves. */
final readonly class ProfileController
{
    public function __construct(private ProfileImages $images) {}

    /** The own name, address and public profile. */
    public function show(Request $request, Context $context): ProfileResource
    {
        return $this->describe($request->user());
    }

    public function update(UpdateProfileRequest $request, Context $context): ProfileResource
    {
        $user = $request->user();
        $user->patch($request->changes())->save();

        return $this->describe($user);
    }

    /** A picture in JPEG, PNG or GIF. A large one is scaled down. */
    public function storeImage(ProfileImageRequest $request, Context $context): ProfileResource
    {
        if (! $this->images->save($request->user(), $request->upload())) {
            throw ValidationException::withMessages(['uploadId' => __('account.imageNotUsable')]);
        }

        return $this->describe($request->user());
    }

    public function destroyImage(Request $request, Context $context): Response
    {
        $this->images->delete($request->user());

        return response()->noContent();
    }

    /** What was added to the record at ORCID stays there. */
    public function destroyOrcid(Request $request, Context $context, RemoveOrcid $remove): Response
    {
        $remove->handle($request->user(), $context, $request->user());

        return response()->noContent();
    }

    private function describe(User $user): ProfileResource
    {
        return new ProfileResource($user->load(['invitations' => fn ($query) => $query->open()]));
    }
}
