<?php

namespace App\Filament\Resources\Redirects;

use App\Enums\NavigationGroup;
use App\Enums\Site;
use App\Filament\Exports\RedirectExporter;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Filament\Support\TableExports;
use App\Models\Redirect;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Old address → new address (301/302), applied to public pages that would otherwise be "not found". */
class RedirectResource extends BaseResource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'settings/redirects';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('from_path')
                ->label(__('From path'))
                ->placeholder('/old-page')
                ->helperText(__('The old address on this website, without the domain.'))
                ->required()
                ->maxLength(255)
                ->notRegex('~^https?://~i')
                ->dehydrateStateUsing(fn (string $state) => Redirect::normalize($state))
                // Compare normalised paths: "/Old/" and "old" are the same rule.
                ->rule(fn (Get $get, ?Redirect $record) => function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
                    $taken = Redirect::where('from_path', Redirect::normalize((string) $value))
                        ->where(fn ($q) => filled($get('site')) ? $q->where('site', $get('site')) : $q->whereNull('site'))
                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                        ->exists();

                    if ($taken) {
                        $fail(__('A redirect from this path already exists.'));
                    }
                }),
            TextInput::make('to_url')
                ->label(__('To'))
                ->placeholder('/new-page or https://…')
                ->required()
                ->maxLength(255)
                ->regex('~^(/|https?://)~i')
                ->validationMessages(['regex' => __('Start with / or https://')]),
            Select::make('status_code')
                ->label(__('Type'))
                ->options([301 => __('301 — moved permanently'), 302 => __('302 — temporary')])
                ->default(301)
                ->required(),
            Select::make('site')->label(__('Website'))->options(Site::class)->placeholder(__('Both websites')),
            Toggle::make('is_active')->label(__('Active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('from_path')->label(__('From path'))->searchable()->fontFamily('mono'),
                TextColumn::make('to_url')->label(__('To'))->searchable()->limit(50)->fontFamily('mono'),
                TextColumn::make('status_code')->label(__('Type'))->badge()->color(fn (int $state) => $state === 301 ? 'success' : 'warning'),
                TextColumn::make('site')->label(__('Website'))->badge()->placeholder(__('Both websites')),
                TextColumn::make('hits')->label(__('Hits'))->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label(__('Last hit'))->since()->sortable()->placeholder('—'),
                ToggleColumn::make('is_active')->label(__('Active')),
            ])
            ->filters([
                SelectFilter::make('site')->label(__('Website'))->options(Site::class),
                SelectFilter::make('status_code')->label(__('Type'))->options([301 => '301', 302 => '302']),
                TernaryFilter::make('is_active')->label(__('Active')),
            ])
            ->headerActions([TableExports::header(RedirectExporter::class)])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    ...TableExports::bulk(RedirectExporter::class),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRedirects::route('/')];
    }
}
