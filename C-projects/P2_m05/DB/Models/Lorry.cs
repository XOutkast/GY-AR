namespace DB.Models;

// Definiera Lorry som arv från Vehicle.
public class Lorry : Vehicle
{
    // Initiera alla värden i konstruktorn.
    public Lorry(string regNr, string make, string model, int year, bool forSale, int load)
        : base(regNr, make, model, year, forSale)
    {
        Load = load;
    }

    // Spara och hämta maxlast.
    public int Load { get; set; }

    // Returnera fordonstyp för listvisning.
    public override string VehicleType => "Lastbil";
}
