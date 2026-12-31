<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Board;

use App\Application\UseCase\Board\DeleteUserFromBoardUseCase;
use App\Infrastructure\Http\Validator\UuidValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Attributes as OA;

final class DeleteUserFromBoardController
{
    public function __construct(
        private readonly DeleteUserFromBoardUseCase $use_case,
        private readonly UuidValidator $uuid_validator
    ) {}

    #[OA\Delete(
        path: '/api/private/boards/{id}/users/{user_id}',
        summary: 'Remove a user from a board.',
        description: 'Removes a user from a specific board. The requester must be an ADMIN or OWNER, or be removing themselves.',
        tags: ['Boards'],
        security: [['bearerAuth' => []]]
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        required: true,
        description: 'The unique identifier of the board.',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Parameter(
        name: 'user_id',
        in: 'path',
        required: true,
        description: 'The unique identifier of the user to remove.',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'User removed from the board successfully.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(property: 'message', type: 'string', example: 'User deleted from the board successfully.')
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Bad request (e.g., malformed board id).',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'The board_id must be a valid UUID.')
            ]
        )
    )]
    #[OA\Response(
        response: 403,
        description: 'Permission denied.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Only owners and admins can remove other members from the board.')
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'Board or membership not found.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'The user is not a member of this board.')
            ]
        )
    )]
    #[OA\Response(
        response: 409,
        description: 'The owner cannot leave the board.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'An owner cannot leave the board. You must delete it instead.')
            ]
        )
    )]
    #[OA\Response(
        response: 500,
        description: 'Internal server error.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Internal server error.')
            ]
        )
    )]
    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $jwt_payload = $request->getAttribute('jwt_payload');

        $this->use_case->execute(
            board_id: $this->uuid_validator->validate($args['id'] ?? null, 'board_id'),
            user_id: $this->uuid_validator->validate($args['user_id'] ?? null, 'user_id'),
            requester_id: strval($jwt_payload->sub)
        );

        $response->getBody()->write(
            json_encode([
                'status' => 'success',
                'message' => 'User deleted from the board successfully.'
            ])
        );

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }
}
