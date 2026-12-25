<?php

namespace App\Filament\Resources\SurveyAnswers;

use App\Filament\Resources\SurveyAnswers\Pages\ManageSurveyAnswers;
use App\Models\SurveyAnswer;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Answers to the one-question "why didn't you buy" email. */
class SurveyAnswerResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = SurveyAnswer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?string $navigationLabel = 'Why buyers did not buy';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->modifyQueryUsing(fn (Builder $query) => $query->with(['deal.island', 'enquiry.island']))
            ->columns([
                TextColumn::make('reason')->badge()->formatStateUsing(fn (string $state) => SurveyAnswer::REASONS[$state] ?? $state),
                TextColumn::make('note')->limit(80)->wrap()->placeholder('-'),
                TextColumn::make('island')->label('Island')->state(fn (SurveyAnswer $a) => ($a->deal?->island ?? $a->enquiry?->island)?->getTranslation('title', 'en'))->placeholder('-'),
                TextColumn::make('created_at')->label('Answered')->dateTime()->sortable(),
            ])
            ->filters([SelectFilter::make('reason')->options(SurveyAnswer::REASONS)])
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSurveyAnswers::route('/')];
    }
}
