<?php

namespace App\Filament\Resources\WantedPosts;

use App\Filament\Resources\WantedPosts\Pages\ManageWantedPosts;
use App\Models\WantedPost;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WantedPostResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = WantedPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Wanted board';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')->options(['pending' => 'Waiting for review', 'approved' => 'On the board', 'closed' => 'Closed'])->required(),
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->maxLength(160),
            Textarea::make('description')->required()->maxLength(1000)->helperText('Remove any phone number, email or link before approving.')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('description')->limit(70),
            TextColumn::make('name')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('status')->badge(),
            TextColumn::make('replies_count')->label('Replies'),
            TextColumn::make('created_at')->date(),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWantedPosts::route('/')];
    }
}
