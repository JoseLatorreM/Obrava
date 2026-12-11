<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Enums\ProductAvailability;
use App\Models\Product;
use App\Services\Media\CloudinaryService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Producto maestro';

    protected static ?string $pluralModelLabel = 'Productos maestros';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificación maestra y homologación')
                ->columns(3)
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre técnico')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('obrava_sku')
                        ->label('SKU Maestro OBRAVA')
                        ->maxLength(80),
                    TextInput::make('sku')
                        ->label('SKU Interno / Referencia')
                        ->maxLength(100),
                    TextInput::make('unit')
                        ->label('Unidad de venta normalizada')
                        ->default('unidad')
                        ->required(),
                    TextInput::make('mpn')
                        ->label('MPN (Código fabricante)')
                        ->maxLength(100),
                    TextInput::make('gtin')
                        ->label('GTIN / EAN')
                        ->maxLength(32),
                    Select::make('category_id')
                        ->label('Categoría')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('brand_id')
                        ->label('Marca')
                        ->relationship('brand', 'name')
                        ->searchable()
                        ->preload(),
                    Textarea::make('short_description')
                        ->label('Descripción breve')
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Descripción técnica completa')
                        ->rows(4)
                        ->columnSpanFull(),
                ]),
            Section::make('Precio neto B2B referencial y estado')
                ->columns(4)
                ->schema([
                    TextInput::make('price')
                        ->label('Precio neto B2B (CLP, sin IVA)')
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    TextInput::make('stock')
                        ->label('Stock referencial')
                        ->numeric(),
                    Select::make('availability')
                        ->label('Disponibilidad pública')
                        ->options(ProductAvailability::class)
                        ->default(ProductAvailability::OnRequest)
                        ->required(),
                    TextInput::make('lead_time_days')
                        ->label('Plazo (días hábiles)')
                        ->numeric(),
                    Toggle::make('is_active')
                        ->label('Publicado en catálogo')
                        ->default(true),
                    Toggle::make('is_featured')
                        ->label('Destacado en inicio')
                        ->default(false),
                ]),
            Section::make('Ficha logística y condiciones de despacho')
                ->columns(4)
                ->schema([
                    TextInput::make('weight_kg')->label('Peso bruto (kg)')->numeric()->step('0.01'),
                    TextInput::make('length_cm')->label('Largo (cm)')->numeric()->step('0.1'),
                    TextInput::make('width_cm')->label('Ancho (cm)')->numeric()->step('0.1'),
                    TextInput::make('height_cm')->label('Alto (cm)')->numeric()->step('0.1'),
                    TextInput::make('origin_region')->label('Región bodega'),
                    TextInput::make('origin_commune')->label('Comuna bodega'),
                    Toggle::make('is_fragile')->label('Frágil'),
                    Toggle::make('is_hazardous')->label('Carga peligrosa (IMO)'),
                    Toggle::make('is_stackable')->label('Apilable')->default(true),
                    Toggle::make('requires_pallet_or_crane')->label('Requiere pallet / grúa'),
                ]),
            Section::make('Ficha técnica')
                ->schema([
                    Repeater::make('attributes')
                        ->relationship()
                        ->label('Especificaciones')
                        ->columns(3)
                        ->schema([
                            TextInput::make('name')->label('Atributo')->required(),
                            TextInput::make('value')->label('Valor')->required(),
                            Toggle::make('is_public')
                                ->label('Visible en ficha pública')
                                ->default(true),
                        ])
                        ->defaultItems(0),
                ]),
            Section::make('Imágenes del producto (Cloudinary)')
                ->schema([
                    Toggle::make('has_authorized_image')
                        ->label('Mostrar imagen autorizada en catálogo')
                        ->default(true),
                    Repeater::make('images')
                        ->relationship('images')
                        ->label('Imágenes')
                        ->columns(3)
                        ->schema([
                            FileUpload::make('cloudinary_upload')
                                ->label('Subir a Cloudinary')
                                ->image()
                                ->maxSize(5120)
                                ->live()
                                ->dehydrated(false)
                                ->afterStateUpdated(function (mixed $state, Set $set): void {
                                    $file = is_array($state) ? reset($state) : $state;
                                    if (! $file instanceof TemporaryUploadedFile) {
                                        return;
                                    }

                                    try {
                                        $uploaded = app(CloudinaryService::class)->upload($file);
                                        $set('source_url', $uploaded['secure_url']);
                                        $set('path', null);
                                        $set('cloudinary_upload', null);

                                        Notification::make()
                                            ->success()
                                            ->title('Imagen subida a Cloudinary')
                                            ->send();
                                    } catch (\Throwable $e) {
                                        Notification::make()
                                            ->danger()
                                            ->title('Error al subir imagen a Cloudinary')
                                            ->body($e->getMessage())
                                            ->send();
                                    }
                                }),
                            TextInput::make('source_url')
                                ->label('URL de imagen (se llena sola al subir)')
                                ->url()
                                ->required()
                                ->maxLength(1000),
                            TextInput::make('sort_order')
                                ->label('Orden')
                                ->numeric()
                                ->default(0),
                        ])
                        ->defaultItems(0),
                ]),
            Section::make('Protección contra sobrescritura en importaciones')
                ->schema([
                    CheckboxList::make('locked_fields')
                        ->label('Campos bloqueados')
                        ->columns(3)
                        ->options([
                            'name' => 'Nombre',
                            'short_description' => 'Descripción breve',
                            'description' => 'Descripción completa',
                            'price' => 'Precio neto B2B',
                            'stock' => 'Stock',
                            'category_id' => 'Categoría',
                            'is_featured' => 'Destacado',
                            'attributes' => 'Ficha técnica',
                            'images' => 'Imágenes',
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('obrava_sku')->label('SKU OBRAVA')->placeholder('—')->searchable()->sortable(),
                TextColumn::make('name')->label('Producto maestro')->searchable()->sortable()->limit(42),
                TextColumn::make('brand.name')->label('Marca')->placeholder('—')->sortable(),
                TextColumn::make('unit')->label('Unidad'),
                TextColumn::make('price')
                    ->label('Neto B2B')
                    ->formatStateUsing(fn (int $state): string => '$'.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('supplier_offers_count')
                    ->counts('supplierOffers')
                    ->label('Ofertas prov.'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Categoría')->relationship('category', 'name'),
                TernaryFilter::make('is_active')->label('Publicado'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
