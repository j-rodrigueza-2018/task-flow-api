<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Board;

use App\Application\UseCase\Board\AddUserToBoardUseCase;
use App\Domain\Entity\BoardUser;
use App\Domain\Enum\BoardRole;
use App\Domain\Exception\ValidationException;
use App\Infrastructure\Http\Validator\StringValidator;
use App\Infrastructure\Http\Validator\UuidValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use OpenApi\Attributes as OA;

final class AddUserToBoardController
{
    public function __construct(
        private readonly AddUserToBoardUseCase $use_case,
        private readonly StringValidator $string_validator,
        private readonly UuidValidator $uuid_validator
    ) {}

    #[OA\Post(
        path: '/api/private/boards/{id}/users',
        summary: 'Add a user to a board.',
        description: 'Assigns a user to a specific board with a given role. Requires ADMIN or OWNER privileges.',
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
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['user_id', 'role'],
            properties: [
                new OA\Property(
                    property: 'user_id',
                    type: 'string',
                    format: 'uuid',
                    example: 'b1c2d3e4-f5g6-7890-hijk-lm1234567890',
                    description: 'The unique identifier of the user to add.'
                ),
                new OA\Property(
                    property: 'role',
                    type: 'string',
                    enum: BoardRole::class,
                    example: 'MEMBER',
                    description: 'The role to assign to the user on the board.'
                )
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'User added to board successfully.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(property: 'message', type: 'string', example: 'User added to board successfully.'),
                new OA\Property(property: 'data', ref: BoardUser::class)
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Bad request, missing fields or invalid role.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'The user_id cannot be empty.')
            ]
        )
    )]
    #[OA\Response(
        response: 403,
        description: 'Permission denied.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Requester does not have permission to add users to this board.')
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'Board or user not found.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'Board not found.')
            ]
        )
    )]
    #[OA\Response(
        response: 409,
        description: 'The user is already a member of the board.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'error'),
                new OA\Property(property: 'message', type: 'string', example: 'The user is already a member of this board.')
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
        $request_data = (array) $request->getParsedBody();

        $board_role = BoardRole::tryFrom(
            $this->string_validator->validate(
                $request_data['role'] ?? '',
                'role'
            )
        );
        if ($board_role === null) {
            throw new ValidationException('Invalid role provided. Please check the accepted roles.');
        }

        $board_user = $this->use_case->execute(
            board_id: $this->uuid_validator->validate($args['id'] ?? null, 'board_id'),
            user_id: $this->uuid_validator->validate($request_data['user_id'] ?? null, 'user_id'),
            board_role: $board_role,
            requester_id: strval($jwt_payload->sub)
        );

        $payload = json_encode([
            'status' => 'success',
            'message' => 'User added to board successfully.',
            'data' => [
                'id' => $board_user->getId(),
                'board_id' => $board_user->getBoardId(),
                'user_id' => $board_user->getUserId(),
                'role' => $board_user->getRole()->value,
                'created_at' => $board_user->getCreatedAt()->format('Y-m-d H:i:s'),
                'updated_at' => $board_user->getUpdatedAt()->format('Y-m-d H:i:s')
            ]
        ]);

        $response->getBody()->write($payload);

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
    }
}
