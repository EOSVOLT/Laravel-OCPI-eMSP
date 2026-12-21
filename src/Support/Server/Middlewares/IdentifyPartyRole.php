<?php

namespace Ocpi\Support\Server\Middlewares;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Ocpi\Models\PartyRole;
use Ocpi\Support\Enums\OcpiClientErrorCode;
use Ocpi\Support\Traits\Server\Response as ServerResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * @todo, revisit when doing an EMSP role
 */
class IdentifyPartyRole
{
    use ServerResponse;

    public function handle(Request $request, Closure $next): Response
    {
        // Retrieve PartyRole information from route.
        $partyRoleCountryCode = $request->route('countryCode');
        $partyRoleCode = $request->route('partyId');

        if ($partyRoleCountryCode === null || $partyRoleCode === null) {
            return $this->ocpiClientErrorResponse(
                statusCode: OcpiClientErrorCode::NotEnoughInformation,
                statusMessage: 'Country code or Party ID is missing.',
            );
        }

        // Retrieve PartyRole. A code is unique only among the peers of the role the request was
        // authenticated for (set by IdentifyParty), the same peer can be connected to several of ours.
        /** @var PartyRole|null $authenticatedRole */
        $authenticatedRole = Context::getHidden('party_role');
        $partyRole = PartyRole::query()
            ->where('country_code', $partyRoleCountryCode)
            ->where('code', $partyRoleCode)
            ->when(null !== $authenticatedRole, function (Builder $query) use ($authenticatedRole) {
                $query->where('parent_role_id', $authenticatedRole->id);
            })
            ->first();

        if ($partyRole === null) {
            return $this->ocpiClientErrorResponse(
                statusCode: OcpiClientErrorCode::InvalidParameters,
                statusMessage: 'Invalid Party.',
            );
        }

        // Add information to Context.
        Context::add('party_role_id', $partyRole->id);
        Context::add('party_role_party_id', $partyRole->party_id);

        return $next($request);
    }
}
