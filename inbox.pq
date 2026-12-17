// Путь к отдельной папке для CSV. Для теста в другой книге укажите папку демо и Demo = true.
let
    FolderPath = "C:\TOS\Входящие",
    Demo = false,
    Prefix = if Demo then "DEMO-" else "TOS-",
    Columns = {"ID заявки", "Дата и время (Тольятти)", "Имя", "Телефон", "Адрес", "Тариф", "Скорость, Мбит/с", "Стоимость, ₽/мес"},
    ReadFile = (data as binary) as table =>
        let
            Csv = Csv.Document(data, [Delimiter=";", Encoding=65001, QuoteStyle=QuoteStyle.Csv]),
            WithHeaders = Table.PromoteHeaders(Csv, [PromoteAllScalars=true]),
            Fields = Table.SelectColumns(WithHeaders, Columns),
            Matching = Table.SelectRows(Fields, each Text.StartsWith([ID заявки], Prefix))
        in
            Matching,
    Files = Table.SelectRows(Folder.Contents(FolderPath), each
        Text.Lower([Extension] ?? "") = ".csv" and
        Text.StartsWith(Text.Lower([Name]), "tos-") and
        Text.StartsWith(Text.Lower([Name]), "tos-demo") = Demo and
        [Attributes]?[Hidden]? <> true),
    Combined = Table.Combine(List.Transform(Files[Content], ReadFile), Columns),
    WithNulls = Table.ReplaceValue(Combined, "", null, Replacer.ReplaceValue, {"Скорость, Мбит/с", "Стоимость, ₽/мес"}),
    Typed = Table.TransformColumnTypes(WithNulls, {
        {"ID заявки", type text}, {"Дата и время (Тольятти)", type datetime},
        {"Имя", type text}, {"Телефон", type text}, {"Адрес", type text}, {"Тариф", type text},
        {"Скорость, Мбит/с", Int64.Type}, {"Стоимость, ₽/мес", Int64.Type}
    }, "ru-RU"),
    Unique = Table.Distinct(Typed, {"ID заявки"}),
    Inbox = Table.Sort(Unique, {{"Дата и время (Тольятти)", Order.Descending}, {"ID заявки", Order.Descending}})
in
    Inbox
