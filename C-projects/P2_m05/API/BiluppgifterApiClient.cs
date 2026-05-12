using System.Net.Http.Headers;
using Newtonsoft.Json;
using Newtonsoft.Json.Linq;

namespace API_;

// BiluppgifterApiClient - hantera API-anrop till Biluppgifter
// Skicka lookup-forfragan och returnera normaliserat resultat
public sealed class BiluppgifterApiClient
{
    private readonly HttpClient httpClient;

    public BiluppgifterApiClient(string token)
    {
        // Ateranvand HttpClient for battre prestanda och mindre overhead
        httpClient = new HttpClient
        {
            BaseAddress = new Uri("https://data.biluppgifter.se/")
        };

        // Folj officiell auth-stil: Bearer-tokenheader + json accept + user agent
        httpClient.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", token);
        httpClient.DefaultRequestHeaders.Accept.ParseAdd("application/json");
        httpClient.DefaultRequestHeaders.UserAgent.ParseAdd("CarAPI/1.0");
    }

    public async Task<VehicleLookupResult> GetVehicleByRegNoAsync(string regNo, CancellationToken cancellationToken = default)
    {
        // Rensa och URL-koda registreringsnumret innan anrop
        var encodedRegNo = Uri.EscapeDataString(regNo.Trim().ToUpperInvariant());
        var call = $"api/v1/lookup/vehicle/regno/{encodedRegNo}";

        // Skicka GET-anrop och las body som text
        using var response = await httpClient.GetAsync(call, cancellationToken);
        var rawJson = await response.Content.ReadAsStringAsync(cancellationToken);

        // Skapa tydligt undantag om API svarar med felkod
        if (!response.IsSuccessStatusCode)
        {
            var status = (int)response.StatusCode;
            throw new HttpRequestException($"Fjärrservern returnerade ett fel: ({status}) {response.ReasonPhrase}");
        }

        // Tolka som JObject for flexibel hamtning av falt via paths
        var json = JObject.Parse(rawJson);

        // Testa flera mojliga paths per falt eftersom API-strukturen kan variera
        var result = new VehicleLookupResult
        {
            RegNo = GetString(json, "data.attributes.regno", "data.regno", "vehicle.regno"),
            Type = GetString(json, "data.basic.data.type", "data.type", "data.attributes.type", "vehicle.type"),
            Make = GetString(json, "data.basic.data.make", "data.model.data.make", "vehicle.make"),
            Model = GetString(json, "data.basic.data.model", "data.model.data.model", "vehicle.model"),
            ModelYear = GetString(json, "data.basic.data.model_year", "vehicle.model_year"),
            Color = GetString(json, "data.basic.data.color", "vehicle.color"),
            RawJson = json.ToString(Formatting.Indented)
        };

        // Anvand inmatat regno som fallback om API saknar regno
        if (string.IsNullOrWhiteSpace(result.RegNo))
        {
            result.RegNo = regNo;
        }

        return result;
    }

    private static string GetString(JToken root, params string[] paths)
    {
        // Returnera forsta icke-tomma traffen i listan av JSON-paths
        foreach (var path in paths)
        {
            var value = root.SelectToken(path)?.ToString();
            if (!string.IsNullOrWhiteSpace(value))
            {
                return value;
            }
        }

        return string.Empty;
    }
}

// VehicleLookupResult - overfor fordonsdata till formularet
public sealed class VehicleLookupResult
{
    public string RegNo { get; set; } = string.Empty;
    public string Type { get; set; } = string.Empty;
    public string Make { get; set; } = string.Empty;
    public string Model { get; set; } = string.Empty;
    public string ModelYear { get; set; } = string.Empty;
    public string Color { get; set; } = string.Empty;
    public string RawJson { get; set; } = string.Empty;
}
