<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\RoleEnum;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                Select::make('role')
                    ->options(RoleEnum::options())
                    ->required()
                    ->default(RoleEnum::User)
                    ->visible(function (string $operation, ?User $record): bool {
                        $currentUser = auth()->user();

                        if (! $currentUser || ! $currentUser->isAdmin()) {
                            return false;
                        }

                        if ($operation === 'create') {
                            return true;
                        }

                        return $record && $currentUser->id !== $record->id;
                    }),
                DateTimePicker::make('email_verified_at')
                    ->readOnly(),
                TextInput::make('password')
                    ->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
            ]);
    }
}
