<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Board;

use App\Application\UseCase\Board\GetBoardUsersUseCase;
use App\Infrastructure\Http\Validator\UuidValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenAPI\Attributes as OA;

final class GetBoardUsersController
{
    public function __construct(
        private readonly GetBoardUsersUseCase $use_case,
        private readonly UuidValidator $uuid_validator
    ) {}

    #[OA\Get(
        path: '/api/private/boards/{id}/users',
        summary: 'Get all users of a board.',
        description: 'Retrieves a list of all users belonging to a specific board. The requester must be a member of the board.',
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
    #[OA\Response(
        response: 200,
        description: 'Board users retrieved successfully.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(property: 'message', type: 'string', example: 'Board users retrieved successfully.'),
                new OA\Property(
                    property: 'data',
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                            new OA\Property(property: 'board_id', type: 'string', format: 'uuid'),
                            new OA\Property(property: 'user_id', type: 'string', format: 'uuid'),
                            new OA\Property(property: 'role', type: 'string', example: 'MEMBER'),
                            new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                            new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
                        ]
                    )
                )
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
                new OA\Property(property: 'message', type: 'string', example: 'Requester does not have permission to access this board.')
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'Board not found.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Board not found.')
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

        $board_users = $this->use_case->execute(
            board_id: $this->uuid_validator->validate($args['id'] ?? null, 'board_id'),
            requester_id: strval($jwt_payload->sub)
        );

        $board_users_data = array_map(fn($board_user) => [
            'id' => $board_user->getId(),
            'board_id' => $board_user->getBoardId(),
            'user_id' => $board_user->getUserId(),
            'role' => $board_user->getRole()->value,
            'created_at' => $board_user->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at' => $board_user->getUpdatedAt()->format('Y-m-d H:i:s')
        ], $board_users);

        $response->getBody()->write(
            json_encode([
                'status' => 'success',
                'message' => 'Board users retrieved successfully.',
                'data' => $board_users_data
            ])
        );

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }
}
